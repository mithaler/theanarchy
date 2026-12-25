<?php

use Bga\GameFramework\UserException;
use BGA\Games\theanarchy\Game;
use BGA\Games\theanarchy\Resource;
use BGA\Games\theanarchy\Boxes\BoxType;
use BGA\Games\theanarchy\Boxes\Reward;

class Tactics extends BoxType {
    public string $name = "TACTICS";

    public function translatedName(): string {
        return clienttranslate("Tactics");
    }

    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        if (
            !$this->canPay($game, $playerId, [Resource::PATRONS]) &&
            !$this->canPay($game, $playerId, [Resource::KNIGHTS])
        ) {
            return [];
        }

        $warcraft = $this->highestCheckedBox($playerId, $currBoxes, section: "WARCRAFT");
        $highestFilled = $this->highestCheckedBox($playerId, $currBoxes);

        if ($highestFilled < 5 && $warcraft >= $highestFilled * 2 + 1) {
            return [$highestFilled + 1];
        }
        return [];
    }

    public function check(
        Game $game,
        int $playerId,
        int|null $boxId = null,
        bool $pay = true,
        string|null $choice = null,
    ): Reward {
        // $choice is dash-separated: which resource the player paid, and which tactic the player wants
        $choices = explode("-", $choice);
        if (count($choices) != 2) {
            throw new UserException("Invalid choice");
        }
        $cost = [Resource::from($choices[0])];

        if (!in_array($choices[1], ["COVERS", "ROCKS", "HOT OIL", "LOGS", "BOLTS"])) {
            throw new UserException("Invalid tactic");
        }
        if (!$this->canPay($game, $playerId, $cost)) {
            throw new UserException("You can't afford that");
        }
        if (
            $this->highestCheckedBox(
                $playerId,
                $game->allCheckedBoxes($playerId),
                section: $choices[1],
            ) != 0
        ) {
            throw new UserException("You already have that tactic");
        }

        $reward = Reward::boxes($this->name, $boxId, [$choices[1]], $cost);
        return $this->checkAndPay($game, $playerId, $boxId, true, $cost, $reward);
    }
}

/**
 * A tactic use that is paid for, and may or may not have been used.
 * (SpentTactic below counts actual uses.)
 */
abstract class AvailableTactic extends BoxType {
    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        $highest = $this->highestCheckedBox($playerId, $currBoxes);
        if (
            $highest >= 1 &&
            $highest < 16 &&
            $this->canPay($game, $playerId, [Resource::MATERIALS])
        ) {
            return [$highest + 1];
        }
        return [];
    }

    public function check(
        Game $game,
        int $playerId,
        ?int $boxId = null,
        bool $pay = true,
        ?string $choice = null,
    ): Reward {
        if (!$pay && $boxId == null) {
            $boxId = 1;
            $reward = new Reward($this->name, 1, [Resource::SOLDIERS], [$this->name => [2]]);
        } elseif ($boxId > 1 && $boxId < 16) {
            $reward = Reward::none($this->name, $boxId);
        } else {
            throw new UserException("Invalid tactics request");
        }
        return $this->checkAndPay($game, $playerId, $boxId, $pay, [Resource::MATERIALS], $reward);
    }
}

class Covers extends AvailableTactic {
    public string $name = "COVERS";
    public function translatedName(): string {
        return clienttranslate("Covers");
    }
}

class Rocks extends AvailableTactic {
    public string $name = "ROCKS";
    public function translatedName(): string {
        return clienttranslate("Rocks");
    }
}

class HotOil extends AvailableTactic {
    public string $name = "HOT OIL";
    public function translatedName(): string {
        return clienttranslate("Hot Oil");
    }
}

class Logs extends AvailableTactic {
    public string $name = "LOGS";
    public function translatedName(): string {
        return clienttranslate("Logs");
    }
}

class Bolts extends AvailableTactic {
    public string $name = "BOLTS";
    public function translatedName(): string {
        return clienttranslate("Bolts");
    }
}

/** A tactic use that has already been spent. */
abstract class SpentTactic extends BoxType {
    abstract public string $availableTacticName { get; }

    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        // never bought directly, only checked during the attack phase when spent
        return [];
    }

    public function check(
        Game $game,
        int $playerId,
        ?int $boxId = null,
        bool $pay = true,
        ?string $choice = null,
    ): Reward {
        $currBoxes = $game->allCheckedBoxes($playerId);
        $boxId = $this->highestCheckedBox($playerId, $currBoxes) + 1;
        if (
            $this->highestCheckedBox($playerId, $currBoxes, section: $this->availableTacticName) <
            $boxId
        ) {
            throw new UserException("Tactic not available");
        }
        $reward = Reward::none($this->name, $boxId, undoable: false);
        return $this->checkAndPay($game, $playerId, $boxId, false, [], $reward);
    }
}

class SpentCovers extends SpentTactic {
    public string $name = "SPENT COVERS";
    public function translatedName(): string {
        return clienttranslate("Covers");
    }
    public string $availableTacticName = "COVERS";
}

class SpentRocks extends SpentTactic {
    public string $name = "SPENT ROCKS";
    public function translatedName(): string {
        return clienttranslate("Rocks");
    }
    public string $availableTacticName = "ROCKS";
}

class SpentHotOil extends SpentTactic {
    public string $name = "SPENT HOT OIL";
    public function translatedName(): string {
        return clienttranslate("Hot Oil");
    }
    public string $availableTacticName = "HOT OIL";
}

class SpentLogs extends SpentTactic {
    public string $name = "SPENT LOGS";
    public function translatedName(): string {
        return clienttranslate("Logs");
    }
    public string $availableTacticName = "LOGS";
}

class SpentBolts extends SpentTactic {
    public string $name = "SPENT BOLTS";
    public function translatedName(): string {
        return clienttranslate("Bolts");
    }
    public string $availableTacticName = "BOLTS";
}
