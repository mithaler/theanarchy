<?php
declare(strict_types=1);

namespace BGA\Games\theanarchy\Boxes;

require_once __DIR__ . "/../Constants.php";
require_once __DIR__ . "/BoxType.php";

use Bga\GameFramework\UserException;
use BGA\Games\theanarchy\Game;
use BGA\Games\theanarchy\Resource;
use BGA\Games\theanarchy\Boxes\BoxType;
use BGA\Games\theanarchy\PlunderTile;
use BGA\Games\theanarchy\ScenarioCard;
use BGA\Games\theanarchy\SiegeRequirement;

class WorkerChoice {
    public function __construct(public int $soldiers = 0, public int $knights = 0) {}

    function totalStr(): int {
        return $this->soldiers + $this->knights * 2;
    }

    function toCost(): array {
        $out = [];
        for ($i = 0; $i < $this->soldiers; $i++) {
            $out[] = Resource::SOLDIERS;
        }
        for ($i = 0; $i < $this->knights; $i++) {
            $out[] = Resource::KNIGHTS;
        }
        return $out;
    }
}

class CastleAttack extends BoxType {
    public string $name = "CASTLE ATTACK";

    // TODO: Add special handling for notifications here! This isn't "checking a box"
    public function translatedName(): string {
        return clienttranslate("Castle Attack");
    }

    public static function playerStrCost(array $scenario, int $playerId, int $round): int {
        $position = Game::getUniqueValueFromDB(
            "SELECT MAX(box_id)
            FROM checked_box
            WHERE player_id = $playerId AND section = 'CASTLE ATTACK'",
        );
        if ($position === null) {
            $position = 0;
        }
        return self::strCost($scenario, (int) $position, $round);
    }

    /**
     * Returns the player's strength cost to take the castle for the current round.
     * This includes both the required strength for the current round (on the front
     * of the card), and on the _backs_ of cards between the player's current
     * position and the target.
     * @param ScenarioCard[] $scenario
     * @param int $playerPos
     * @param int $round
     */
    private static function strCost(array $scenario, int $playerPos, int $round): int {
        $targetStr = $scenario[$round]->requiredStrength;
        for ($i = $playerPos + 1; $i < $round; $i++) {
            $targetStr += $scenario[$i]->strOnBack;
        }
        return $targetStr;
    }

    /**
     * @param ScenarioCard[] $scenario
     * @param int $playerPos
     * @param Game $game
     * @param int $round
     * @param int $playerId
     */
    private function hasStrength(array $scenario, int $playerPos, Game $game, int $round, int $playerId) {
        $workers = new WorkerChoice(
            $game->resources(Resource::SOLDIERS)->get($playerId),
            $game->resources(Resource::KNIGHTS)->get($playerId),
        );
        return $workers->totalStr() >= $this->strCost($scenario, $playerPos, $round);
    }

    /**
     * Returns whether the player meets the non-worker requirements for taking this castle.
     * @param Game $game
     * @param ScenarioCard $card
     * @param Box[] $currBoxes
     * @param int $playerId
     */
    private function meetsReqs(Game $game, ScenarioCard $card, array $currBoxes, int $playerId): bool {
        $food = $game->resources(Resource::FOOD)->get($playerId);
        return array_all(
            $card->siegeRequirements,
            fn($req) => match ($req) {
                SiegeRequirement::FOOD => $food >= 1,
                SiegeRequirement::TWO_FOOD => $food >= 2,
                SiegeRequirement::LADDER => self::idFilled(
                    $playerId,
                    "SIEGECRAFT_construction",
                    1,
                    $currBoxes,
                ),
                SiegeRequirement::BALLISTA => self::idFilled(
                    $playerId,
                    "SIEGECRAFT_construction",
                    2,
                    $currBoxes,
                ),
                SiegeRequirement::TREBUCHET => self::idFilled(
                    $playerId,
                    "SIEGECRAFT_construction",
                    4,
                    $currBoxes,
                ),
                SiegeRequirement::BATTERING_RAM => self::idFilled(
                    $playerId,
                    "SIEGECRAFT_construction",
                    5,
                    $currBoxes,
                ),
                SiegeRequirement::TOWER => self::idFilled(
                    $playerId,
                    "SIEGECRAFT_construction",
                    7,
                    $currBoxes,
                ),
                SiegeRequirement::CRANE => self::idFilled(
                    $playerId,
                    "SIEGECRAFT_construction",
                    8,
                    $currBoxes,
                ),
                SiegeRequirement::BLACK_HORSE => self::idFilled($playerId, "STABLES", 4, $currBoxes),
                SiegeRequirement::WHITE_HORSE => self::idFilled($playerId, "STABLES", 8, $currBoxes),
            },
        );
    }

    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        // skip this entirely in siege mode
        if ($game->mode() === "siege") {
            return [];
        }

        $round = $game->round->get();

        // did they already do it this round?
        $highest = $this->highestCheckedBox($playerId, $currBoxes);
        if ($highest >= $round) {
            return [];
        }

        $scenario = ScenarioCard::setForGame($game->mode(), $game->difficulty());
        $currScenario = $scenario[$round];
        if (
            $this->meetsReqs($game, $currScenario, $currBoxes, $playerId) &&
            $this->hasStrength($scenario, $highest, $game, $round, $playerId)
        ) {
            return [$round];
        }
        return [];
    }

    private function reward(Game $game, int $round, int $boxId, array $cost): Reward {
        // base reward by ID
        $reward = match ($round) {
            1 => Reward::boxes($this->name, $boxId, ["BRAVERY" => [null, null]], $cost),
            2 => Reward::boxes($this->name, $boxId, ["BRAVERY" => [null, null, null]], $cost),
            3 => Reward::boxes(
                $this->name,
                $boxId,
                ["BRAVERY" => [null, null, null], "MIGHT" => [null]],
                $cost,
            ),
            4 => Reward::boxes(
                $this->name,
                $boxId,
                ["BRAVERY" => [null, null, null, null], "MIGHT" => [null]],
                $cost,
            ),
            5 => Reward::boxes(
                $this->name,
                $boxId,
                [
                    "BRAVERY" => [null, null, null, null],
                    "MIGHT" => [null, null],
                ],
                $cost,
            ),
        };

        // add plunder
        $plunderId = $game->globals->get("plunder_$round");
        $plunder = PlunderTile::byRoundId($round, $plunderId);
        $reward->resources = [...$reward->resources, ...$plunder->resources];
        return $reward;
    }

    public function check(
        Game $game,
        int $playerId,
        ?int $boxId = null,
        bool $pay = true,
        ?string $choice = null,
    ): ?Reward {
        // in the form of: "{soldiers: 2, knights: 1}"
        $workers = new WorkerChoice(...json_decode($choice, true, flags: JSON_THROW_ON_ERROR));
        $totalStr = $workers->totalStr();

        $round = $game->round->get();
        $playerPos = $this->highestCheckedBox($playerId, $game->allCheckedBoxes($playerId, $this->name));
        $scenario = ScenarioCard::setForGame($game->mode(), $game->difficulty());
        $card = $scenario[$round];

        // non-worker reqs will have been validated by CheckBoxes calling validBoxes before this, but:
        // did the player provide enough str?
        $strCost = $this->strCost($scenario, $playerPos, $round);
        if ($totalStr < $strCost) {
            throw new UserException(
                sprintf("Not enough strength (you need %s, provided %s)", $strCost, $totalStr),
            );
        }

        $cost = $workers->toCost();
        if (\in_array(SiegeRequirement::FOOD, $card->siegeRequirements)) {
            $cost[] = Resource::FOOD;
        } elseif (\in_array(SiegeRequirement::TWO_FOOD, $card->siegeRequirements)) {
            $cost[] = Resource::FOOD;
            $cost[] = Resource::FOOD;
        }
        $reward = $this->reward($game, $round, $boxId, $cost);

        return $this->checkAndPay($game, $playerId, $boxId, true, $cost, $reward);
    }
}
