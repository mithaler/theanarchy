<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * theanarchy implementation : © <Your name here> <Your email address here>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Game.php
 *
 * This is the main file for your game logic.
 *
 * In this PHP file, you are going to defines the rules of the game.
 */
declare(strict_types=1);

namespace Bga\Games\theanarchy;

require_once __DIR__ . "/Constants.php";
require_once __DIR__ . "/Boxes/BoxType.php";
require_once __DIR__ . "/Boxes/Sections.php";

use Bga\GameFramework\Components\Counters\PlayerCounter;
use Bga\GameFramework\Components\Counters\TableCounter;
use Bga\GameFramework\Components\Deck;
use Bga\GameFramework\UserException;

use const Bga\Games\theanarchy\Boxes\SECTIONS;
use const Bga\Games\theanarchy\PATH_CARDS;
use Bga\Games\theanarchy\States\InitialSetup;
use Bga\Games\theanarchy\Resource;
use Bga\Games\theanarchy\PlayerDomainCard;
use Bga\Games\theanarchy\PlayerAttackCard;
use Bga\Games\theanarchy\Boxes\Box;
use BGA\Games\theanarchy\Boxes\CastleAttack;
use Bga\Games\theanarchy\Boxes\Reward;

class Game extends \Bga\GameFramework\Table {
    public static array $CARD_TYPES;

    public TableCounter $round;

    public Deck $pathCards;
    public Deck $domainCards;
    public Deck $attackCards;
    public Deck $finalEscaladeCards;

    /**
     * All player resource counters.
     * @var array<string, PlayerCounter>
     */
    public array $playerResources;

    /**
     * Your global variables labels:
     *
     * Here, you can assign labels to global variables you are using for this game. You can use any number of global
     * variables with IDs between 10 and 99. If you want to store any type instead of int, use $this->globals instead.
     *
     * NOTE: afterward, you can get/set the global variables with `getGameStateValue`, `setGameStateInitialValue` or
     * `setGameStateValue` functions.
     */
    public function __construct() {
        parent::__construct();

        $this->round = $this->bga->counterFactory->createTableCounter("round", 1);

        $this->playerResources = [];
        foreach (Resource::cases() as $resource) {
            $this->playerResources[
                $resource->name
            ] = $this->bga->counterFactory->createPlayerCounter($resource->value);
        }
        $this->pathCards = $this->deckFactory->createDeck("path_card");
        $this->domainCards = $this->deckFactory->createDeck("domain_card");
        $this->attackCards = $this->deckFactory->createDeck("attack_card");
        $this->finalEscaladeCards = $this->deckFactory->createDeck("final_escalade_card");
    }

    /**
     * Computes and returns the current game progression.
     * The number returned must be an integer between 0 and 100.
     * @return int
     */
    public function getGameProgression() {
        return $this->round->get() - 1 * 20;
    }

    public function resources(Resource|string $resource): PlayerCounter {
        if (\is_string($resource)) {
            $resource = Resource::from($resource);
        }
        return $this->playerResources[$resource->name];
    }

    /** The game mode: "classic" or "siege" (that is, with or without player castle attacks). */
    public function mode(): string {
        $option = $this->bga->tableOptions->get(101);
        return $option === 0 ? "classic" : "siege";
    }

    /** The game difficulty: "easy", "medium" or "hard". Affects scenario cards. */
    public function difficulty(): string {
        $option = $this->bga->tableOptions->get(102);
        return match ($option) {
            0 => "easy",
            1 => "medium",
            2 => "hard",
        };
    }

    public function upgradeTableDb($from_version) {
        //       if ($from_version <= 1404301345)
        //       {
        //            // ! important ! Use `DBPREFIX_<table_name>` for all tables
        //
        //            $sql = "ALTER TABLE `DBPREFIX_xxxxxxx` ....";
        //            $this->applyDbUpgradeToAllDB( $sql );
        //       }
        //
        //       if ($from_version <= 1405061421)
        //       {
        //            // ! important ! Use `DBPREFIX_<table_name>` for all tables
        //
        //            $sql = "CREATE TABLE `DBPREFIX_xxxxxxx` ....";
        //            $this->applyDbUpgradeToAllDB( $sql );
        //       }
    }

    protected function getAllDatas(int $currentPlayerId): array {
        $result = [];

        $this->round->fillResult($result);

        $plunder = $this->globals->getall(
            "plunder_1",
            "plunder_2",
            "plunder_3",
            "plunder_4",
            "plunder_5",
        );
        foreach ($plunder as $key => $value) {
            $result["plunder"][(int) substr($key, 8)] = $value;
        }

        $result["players"] = $this->getCollectionFromDb(
            "SELECT player_id AS id, player_score AS score FROM `player`",
        );

        foreach ($this->playerResources as $counter) {
            $counter->fillResult($result);
        }

        // add players' checked boxes
        $checkedBoxes = $this->allCheckedBoxes();
        foreach ($this->boxesByPlayer($checkedBoxes) as $playerId => $boxes) {
            $result["players"][$playerId]["checkedBoxes"] = $boxes;
        }

        // add players' attack cards
        $pathCards = $this->pathCards->getCardsInLocation("hand");
        $attackCards = $this->playerAttacks();
        foreach ($result["players"] as $playerId => &$player) {
            $player["attackCards"] = $this->attackSetRepr(
                array_filter($attackCards, fn($c) => $c->playerId === $playerId),
                $playerId,
            );
            $playerPathCards = array_filter(
                $pathCards,
                fn($c) => (int) $c["location_arg"] === $playerId,
            );
            $player["pathCards"] = array_values(array_map(fn($c) => $c["type"], $playerPathCards));
            $player["defenders"] = [];
            $player["domainCards"] = array_values($this->playerHandCards($playerId));
            $player["michaelmasNumbers"] = [];
        }

        // go through checkedBoxes and add Michaelmas written values
        foreach ($checkedBoxes as $box) {
            if ($box->section === "MICHAELMAS" && $box->writtenValue) {
                $result["players"][$box->playerId]["michaelmasNumbers"][$box->boxId] =
                    $box->writtenValue;
            }
        }

        $defenders = self::getObjectListFromDB(
            "SELECT * FROM castle_defender ORDER BY player_id, type",
        );
        foreach ($defenders as $defender) {
            $playerId = (int) $defender["player_id"];
            unset($defender["player_id"]);
            $defender["id"] = (int) $defender["id"];
            $defender["exhausted"] = $defender["exhausted"] === "1" ? true : false;
            $result["players"][$playerId]["defenders"][] = $defender;
        }

        $mode = $this->mode();
        $difficulty = $this->difficulty();
        $scenario = ScenarioCard::setForGame($mode, $difficulty, true);
        $result["scenario"]["mode"] = $mode;
        $result["scenario"]["difficulty"] = $difficulty;
        $result["scenario"]["cards"] = $scenario;
        $result["scenario"]["castleAttackStrCost"] = CastleAttack::playerStrCost(
            ScenarioCard::setForGame($mode, $difficulty), // indexed by round, not scenario ID
            $currentPlayerId,
            $this->round->get(),
        );

        return $result;
    }

    /**
     * Returns all the player attack cards in the player's queue, in descending order
     * (that is, first incoming attack first). Includes previously succeeded/failed attacks.
     * @param int $playerId
     * @return PlayerAttackCard[]
     */
    public function playerAttacks(?int $playerId = null): array {
        $playerArg = $playerId != null ? "AND card_location_arg = $playerId" : "";

        $attacks = Game::getObjectListFromDB(
            "SELECT
                card_id, card_type, card_type_arg, card_location, card_location_arg,
                'attack' AS type, state, position
            FROM `attack_card`
            WHERE card_location = 'hand' $playerArg

            UNION ALL

            SELECT
                card_id, card_type, card_type_arg, card_location, card_location_arg,
                'finalEscalade' AS type, state, 1 AS position
            FROM `final_escalade_card`
            WHERE card_location = 'hand' $playerArg
            ORDER BY position DESC",
        );
        return array_values(array_map(fn($atk) => PlayerAttackCard::fromCardArray($atk), $attacks));
    }

    // Returns the next attack the player has to deal with (excluding previously
    // succeeded/failed ones). Returns null if the player is done with attacks.
    public function nextPlayerAttack(int $playerId): ?PlayerAttackCard {
        $attacks = $this->playerAttacks($playerId);
        foreach ($attacks as $attack) {
            if ($attack->state !== "success" && $attack->state !== "failed") {
                return $attack;
            }
        }
        return null;
    }

    private function makeCards(int $end, int $start = 1): array {
        $cards = [];
        for ($i = $start; $i <= $end; $i++) {
            $cards[] = ["type" => (string) $i, "type_arg" => 0, "nbr" => 1];
        }
        return $cards;
    }

    public function createDefender(int $currentPlayerId, string $type, string $side) {
        $counter = $this->resources($type);
        if ($counter->get($currentPlayerId) < 1) {
            throw new UserException("You don't have a worker of that type");
        }

        $counter->inc($currentPlayerId, -1);
        Game::DbQuery(
            "INSERT INTO castle_defender (player_id, type, side) VALUES ($currentPlayerId, '$type', '$side')",
        );
        $this->notify->all("createDefender", "", [
            ...$this->playerNotifArgs($currentPlayerId),
            "id" => self::DbGetLastId(),
            "type" => $type,
            "side" => $side,
            "exhausted" => false,
        ]);
    }

    private function initializeDecks(array $playerIds) {
        $pathCards = [];
        foreach (array_keys(PATH_CARDS) as $pathCard) {
            $pathCards[] = ["type" => $pathCard, "type_arg" => 0, "nbr" => 1];
        }
        $this->pathCards->createCards($pathCards);
        $this->pathCards->shuffle("deck");

        foreach ($playerIds as $playerId) {
            $playerDeck = "{$playerId}_deck";
            $this->domainCards->createCards($this->makeCards(24), $playerDeck);
            $this->domainCards->shuffle($playerDeck);
        }

        // attack cards are 1-36, final escalade cards are 37-42
        $this->attackCards->createCards($this->makeCards(36));
        $this->attackCards->shuffle("deck");
        $this->finalEscaladeCards->createCards($this->makeCards(42, start: 37));
        $this->finalEscaladeCards->shuffle("deck");
    }

    private function initializePlunderTiles() {
        $plunder = [];
        $plunder[1] = array_rand(BIG_PLUNDER_TILES);
        $plunder[2] = array_rand(array_diff_key(BIG_PLUNDER_TILES, array_flip([$plunder[1]])));

        $plunder[3] = array_rand(SMALL_PLUNDER_TILES);
        $plunder[4] = array_rand(array_diff_key(SMALL_PLUNDER_TILES, array_flip([$plunder[3]])));
        $plunder[5] = array_rand(
            array_diff_key(SMALL_PLUNDER_TILES, array_flip([$plunder[3], $plunder[4]])),
        );

        foreach ($plunder as $key => $id) {
            $this->globals->set("plunder_$key", $id);
        }
    }

    /**
     * This method is called only once, when a new game is launched. In this method, you must setup the game
     *  according to the game rules, so that the game is ready to be played.
     */
    protected function setupNewGame($players, $options = []): string {
        $this->round->initDb(1);

        foreach (Resource::cases() as $resource) {
            $this->resources($resource)->initDb(array_keys($players), 0);
        }

        // Set the colors of the players with HTML color code. The default below is red/green/blue/orange/brown. The
        // number of colors defined here must correspond to the maximum number of players allowed for the gams.
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos["player_colors"];

        foreach ($players as $playerId => $player) {
            $query_values[] = vsprintf("(%s, '%s', '%s')", [
                $playerId,
                array_shift($default_colors),
                addslashes($player["player_name"]),
            ]);
        }

        static::DbQuery(
            \sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s",
                implode(",", $query_values),
            ),
        );

        $this->insertInitialProduction(array_keys($players));
        $this->initializePlunderTiles();
        $this->initializeDecks(array_keys($players));
        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        // Init game statistics.
        //
        // NOTE: statistics used in this file must be defined in your `stats.inc.php` file.
        // $this->tableStats->init('table_teststat1', 0);
        // $this->playerStats->init('player_teststat1', 0);

        // Activate first player once everything has been initialized and ready.
        $this->activeNextPlayer();

        return InitialSetup::class;
    }

    /**
     * Returns the entire set of attacks the player has to deal with, as shown to the frontend
     * (that is, with hidden cards hidden).
     * @param PlayerAttackCard[] $attacks
     * @param int $playerId
     * @return array<int, array>
     */
    public function attackSetRepr(array $attacks, int $playerId): array {
        $out = [];
        foreach ($attacks as $atk) {
            $out[$atk->position] = $this->attackRepr($atk, $playerId, $atk->state !== "hidden");
        }
        return $out;
    }

    public function attackRepr(PlayerAttackCard $card, int $playerId, bool $visible = true) {
        return $visible
            ? [
                "id" => $card->id,
                "face" => "front",
                "attacks" => $this->attacksBySide($playerId, $card),
            ]
            : ["id" => $card->card->back, "face" => "back"];
    }

    /**
     * Returns all of the player's defenders, by side they're on.
     * If tactics is true, returns only tactics; otherwise, excludes them.
     * @param int $playerId The player ID.
     * @param bool $tactics If true, returns tactics instead of workers.
     * @return array<string, CastleDefender[]>
     */
    public function getCastleDefenders(int $playerId, bool $tactics = false) {
        $query = "SELECT * FROM castle_defender WHERE player_id = $playerId";
        if ($tactics) {
            $query .= " AND type = 'tactic'";
        } else {
            $query .= " AND type != 'tactic'";
        }
        $rows = self::getObjectListFromDb($query);
        $out = [];
        foreach ($rows as $row) {
            $defender = CastleDefender::fromDbArray($row);
            $out[$defender->side->value][] = $defender;
        }
        return $out;
    }

    /**
     * Returns the total strength of an array of defenders.
     * @param CastleDefender[] $defenders The defenders.
     * @return int Their total strength.
     */
    public static function totalStrength(array $defenders): int {
        return array_sum(array_map(fn($def) => $def->strength(), $defenders));
    }

    public function currentScenarioCard(): ScenarioCard {
        $round = $this->round->get();
        return ScenarioCard::setForGame($this->mode(), $this->difficulty())[$round];
    }

    private function insertInitialProduction($playerIds) {
        $query = "INSERT INTO checked_box (player_id, section, box_id) VALUES ";
        $values = [];
        foreach ($playerIds as $playerId) {
            $values[] = "($playerId, 'SERFS', 1)";
            $values[] = "($playerId, 'MATERIALS', 1)";
            $values[] = "($playerId, 'SILVER', 1)";
            $values[] = "($playerId, 'FOOD', 1)";
            $values[] = "($playerId, 'SOLDIERS', 1)";
            $values[] = "($playerId, 'SOLDIERS', 2)";
        }
        $query .= implode(", ", $values);
        static::DbQuery($query);
    }

    /** Debug: jump to a state. */
    public function debug_goToState(int $state = 6) {
        $this->gamestate->jumpToState($state);
    }

    /** Debug: test zombie code. */
    public function debug_playOneMove() {
        $this->bga->debug->playUntil(fn(int $count) => $count == 1);
    }

    public function notifyNewAvailable($playerId, $availBoxes) {
        $this->notify->player($playerId, "newAvailable", "", $availBoxes);
    }

    /** Debug: give me a pile of stuff to check boxes with. */
    public function debug_giveMeResources() {
        $resources = array_reduce(
            ["serfs", "craftsmen", "patrons", "soldiers", "knights", "silver", "food", "materials"],
            function ($items, $resource) {
                $items[$resource] = 10;
                return $items;
            },
            [],
        );

        Reward::resources("DEBUG", 0, $resources, undoable: false)->grant(
            $this,
            (int) $this->getCurrentPlayerId(),
        );
        $currPlayerId = (int) $this->getCurrentPlayerId();
        $newAllCheckedBoxes = $this->allCheckedBoxes($currPlayerId);
        $this->notifyNewAvailable(
            $currPlayerId,
            $this->getAvailableBoxes($currPlayerId, $newAllCheckedBoxes),
        );
    }

    /**
     * Returns all player IDs in the game, in "player order" as assigned by BGA.
     * @return int[]
     */
    public function allPlayerIds(): array {
        return array_map(
            fn($id) => (int) $id,
            $this->getObjectListFromDB("SELECT player_id FROM player ORDER BY player_no ASC", true),
        );
    }

    /**
     * Returns all checked boxes.
     * If playerId is not null, filters down to boxes checked by that player.
     * @param ?int $playerId An optional player ID to filter on.
     * @param ?string $section An optional section to filter on.
     * @return Box[] A list of boxes.
     */
    public function allCheckedBoxes(?int $playerId = null, ?string $section = null): array {
        $query = "SELECT * FROM checked_box";
        $conditions = [];
        if ($playerId) {
            $conditions[] = "player_id = $playerId";
        }
        if ($section) {
            $conditions[] = "section = '$section'";
        }
        if ($conditions) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }
        $query .= " ORDER BY player_id, section, box_id ASC";
        $boxes = $this->getObjectListFromDB($query);
        return array_map(Box::fromDb(...), $boxes);
    }

    /**
     * Returns all boxes currently checkable by the player.
     * @param int $playerId The player to check.
     * @param array $allCheckedBoxes All boxes checked by the player.
     * @return array<string, int[]>
     */
    public function getAvailableBoxes(int $playerId, array $allCheckedBoxes): array {
        return array_reduce(
            SECTIONS,
            function ($acc, $section) use ($allCheckedBoxes, $playerId) {
                $acc[$section->name] = $section->validBoxes($this, $playerId, $allCheckedBoxes);
                return $acc;
            },
            [],
        );
    }

    public function boxesByPlayer(array $boxes): array {
        $out = [];
        foreach ($boxes as $box) {
            $out[$box->playerId][$box->section][] = $box->boxId;
        }
        return $out;
    }

    /**
     * Draws cards from a player's domain card deck, and returns them as rich DomainCard
     * objects with all their hard-coded constants. Includes auto-reshuffling and notifications.
     * @param int $playerId The player ID to draw from.
     * @param int $count The number of cards to draw (we always want 2 or more).
     * @param bool $hold If true, moves the cards to the player's hand; if false, immediately discards.
     * @return PlayerDomainCard[] The cards drawn.
     */
    public function drawDomainCards(int $playerId, int $count, bool $hold): array {
        $playerDeck = "{$playerId}_deck";
        $playerDiscard = "{$playerId}_discard";
        $target = $hold ? "{$playerId}_hand" : $playerDiscard;

        // implement my own reshuffle, the built-in one only supports the magic locations "deck"/"discard"
        $deckCount = $this->domainCards->countCardsInLocation($playerDeck);
        if ($deckCount < $count) {
            // if there are any cards in the deck, draw them first
            $restCards =
                $deckCount > 0
                    ? $this->domainCards->pickCardsForLocation(
                        $deckCount,
                        $playerDeck,
                        $target,
                        no_deck_reform: true,
                    )
                    : [];

            // reshuffle the deck
            $this->domainCards->moveAllCardsInLocation($playerDiscard, $playerDeck);
            $this->domainCards->shuffle($playerDeck);

            // draw whatever we still need to
            $addlCards = $this->domainCards->pickCardsForLocation(
                $count - $deckCount,
                $playerDeck,
                $target,
                no_deck_reform: true,
            );

            // combine draws from before + after reshuffle
            $cards = [...$restCards, ...$addlCards];

            // notify a reshuffle happened
            $this->notify->all(
                "domainReshuffle",
                \clienttranslate('${player_name} reshuffles his domain deck'),
                $this->playerNotifArgs($playerId),
            );
        } else {
            $cards = $this->domainCards->pickCardsForLocation(
                $count,
                $playerDeck,
                $target,
                no_deck_reform: true,
            );
        }

        $this->notify->all(
            "domainDraw",
            \clienttranslate('${player_name} draws ${cardCount} domain cards'),
            [
                ...$this->playerNotifArgs($playerId),
                "cardCount" => \count($cards),
                "cardIds" => array_map(fn($card) => (int) $card["type"], $cards),
                "hold" => $hold,
            ],
        );

        // convert to rich domain card objects with all the data
        $richCards = array_map(fn($card) => PlayerDomainCard::fromCardArray($card), $cards);
        return $richCards;
    }

    function playerNotifArgs(int $playerId) {
        return [
            "player_id" => $playerId,
            "player_name" => $this->getPlayerNameById($playerId),
        ];
    }

    /**
     * Returns the cards in the player's "hand".
     * @param int $playerId
     * @return PlayerDomainCard[]
     */
    function playerHandCards(int $playerId): array {
        return array_map(
            PlayerDomainCard::fromCardArray(...),
            $this->domainCards->getCardsInLocation("{$playerId}_hand"),
        );
    }

    function discardCard(int $playerId, int|string $cardId) {
        $this->domainCards->moveCard((int) $cardId, "{$playerId}_discard");

        // a "card ID" on the frontend is actually the type field on the backend
        $cardTypeId = (int) $this->getUniqueValueFromDB(
            "SELECT card_type FROM domain_card WHERE card_id = $cardId",
        );
        $this->notify->all("domainDiscard", "", [
            "player_id" => $playerId,
            "cardId" => $cardTypeId,
        ]);
    }

    public static function checkBox(
        int $playerId,
        string $section,
        int $boxId,
        ?string $writtenValue = null,
    ) {
        if ($writtenValue) {
            Game::DbQuery(
                "INSERT INTO checked_box (player_id, section, box_id, written_value) VALUES ($playerId, '$section', $boxId, '$writtenValue')",
            );
        } else {
            Game::DbQuery(
                "INSERT INTO checked_box (player_id, section, box_id) VALUES ($playerId, '$section', $boxId)",
            );
        }
    }

    /**
     * Returns the player's "static" defense value of the given defense on the given side.
     * "Static" defense counts anything applied automatically, which doesn't get expended
     * when used (which the player accordingly has no choice about), which is to say:
     * walls, towers, moats and gates.
     * @param int $playerId The player ID.
     * @param mixed $defense The defense type.
     * @param AttackSide $side The side of the attack.
     * @return int The player's defense value on that side.
     */
    public function getSideDefense(int $playerId, ?Defense $defense, AttackSide $side): int {
        $resources = match ($defense) {
            Defense::MOAT => [Resource::MOAT],
            Defense::GATE => [Resource::GATE],
            Defense::WALLS => match ($side) {
                AttackSide::TOP => [Resource::WALL_TOP],
                AttackSide::BOTTOM => [Resource::WALL_BOTTOM],
                AttackSide::LEFT => [Resource::WALL_LEFT],
                AttackSide::RIGHT => [Resource::WALL_RIGHT],
            },
            Defense::TOWERS => match ($side) {
                AttackSide::TOP => [Resource::TOWER_LEFT_TOP, Resource::TOWER_RIGHT_TOP],
                AttackSide::BOTTOM => [Resource::TOWER_LEFT_BOTTOM, Resource::TOWER_RIGHT_BOTTOM],
                AttackSide::LEFT => [Resource::TOWER_LEFT_TOP, Resource::TOWER_LEFT_BOTTOM],
                AttackSide::RIGHT => [Resource::TOWER_RIGHT_TOP, Resource::TOWER_RIGHT_BOTTOM],
            },
            default => [],
        };
        return array_sum(array_map(fn($res) => $this->resources($res)->get($playerId), $resources));
    }

    /**
     * Returns an array of attack sides -> unblocked attack strength. Takes into account:
     * * the card's allowed Defense
     * * the player's allocated Tactics
     * ...but NOT any of the side's enrolled defender workers.
     * Never returns 0 or a negative number; a totally blocked attack will not appear in the result.
     * @param int $playerId The player ID.
     * @param PlayerAttackCard $attack The attack.
     * @return array<string, int>
     */
    public function attacksBySide(int $playerId, PlayerAttackCard $attack): array {
        $scenario = $this->currentScenarioCard();
        $defense = $attack->card->defense;
        $tactics = $this->getCastleDefenders($playerId, tactics: true);

        $out = [];
        foreach ($attack->card->attacks as $letter => $sides) {
            $strength = $scenario->strength($letter);
            foreach ($sides as $side) {
                $defenseValue = $this->getSideDefense($playerId, $defense, $side);
                $tacticsUses = \count($tactics[$side->value] ?? []);
                $unblockedAttack = $strength - $defenseValue - $tacticsUses;
                if ($unblockedAttack > 0) {
                    $out[$side->value] = $unblockedAttack;
                }
            }
        }
        return $out;
    }

    /**
     * Returns whether the player is receiving any attack damage at all from the card.
     * @param int $playerId The player ID.
     * @param PlayerAttackCard $attack The attack.
     * @return bool
     */
    public function receivingDamage(int $playerId, PlayerAttackCard $attack): bool {
        return \count($this->attacksBySide($playerId, $attack)) > 0;
    }
}
