<?php

use Bga\GameFramework\UserException;
use const BGA\Games\theanarchy\Boxes\SECTIONS;

use BGA\Games\theanarchy\Game;
use BGA\Games\theanarchy\Resource;
use BGA\Games\theanarchy\Boxes\BoxType;
use BGA\Games\theanarchy\Boxes\Reward;

abstract class SimpleBuilding extends BoxType {
    function canBuild(Game $game, int $playerId): bool {
        return $this->canPay($game, $playerId, [Resource::CRAFTSMEN, Resource::MATERIALS]);
    }
}

class Keep extends SimpleBuilding {
    public string $name = "KEEP";

    public function translatedName(): string {
        return clienttranslate("Keep");
    }

    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        $last = $this->highestCheckedBox($playerId, $currBoxes);
        $governance = SECTIONS["GOVERNANCE"]->highestCheckedBox($playerId, $currBoxes);
        if ($last == 0) {
            if ($this->canBuild($game, $playerId) && $governance >= 1) {
                return [1];
            }
        } elseif ($last == 4) {
            if (
                $this->canBuild($game, $playerId) &&
                $governance >= 4 &&
                $this->hasSmallCrane($playerId, $currBoxes)
            ) {
                return [5];
            }
        } elseif ($last == 8) {
            if (
                $this->canBuild($game, $playerId) &&
                $governance >= 7 &&
                $this->hasLargeCrane($playerId, $currBoxes)
            ) {
                return [9];
            }
        } elseif ($last < 12 && $this->canPay($game, $playerId, [Resource::PATRONS])) {
            return [$last + 1];
        }
        return [];
    }

    private function materialReward(int $boxId, string $choice, array $cost): Reward {
        if (!\in_array($choice, ["food", "silver", "materials"])) {
            throw new UserException("Invalid reward");
        }
        return Reward::resources($this->name, $boxId, [$choice => 1], $cost);
    }

    private function fourReward(string $choice, array $cost): Reward {
        if (!\in_array($choice, ["WARCRAFT", "WORSHIP", "ENTERTAINMENT"])) {
            throw new UserException("Invalid reward");
        }
        return Reward::boxes($this->name, 4, [$choice, "INFLUENCE"], $cost);
    }

    public function check(
        Game $game,
        int $playerId,
        ?int $boxId = null,
        bool $pay = true,
        ?string $choice = null,
    ): Reward {
        $cost = \in_array($boxId, [1, 5, 9])
            ? [Resource::CRAFTSMEN, Resource::MATERIALS]
            : [Resource::PATRONS];

        $reward = match ($boxId) {
            1, 5, 9 => Reward::boxes($this->name, $boxId, ["INFLUENCE"], $cost),
            2, 6, 10 => Reward::resources($this->name, $boxId, [Resource::KNIGHTS], $cost),
            3, 7, 11 => $this->materialReward($boxId, $choice, $cost),
            4 => $this->fourReward($choice, $cost),
            8 => Reward::boxes(
                $this->name,
                $boxId,
                ["WORSHIP", "ENTERTAINMENT", "INFLUENCE"],
                $cost,
            ),
            12 => Reward::boxes(
                $this->name,
                $boxId,
                ["WARCRAFT", "WORSHIP", "ENTERTAINMENT", "INFLUENCE"],
                $cost,
            ),
        };
        return $this->checkAndPay($game, $playerId, $boxId, $pay, $cost, $reward);
    }
}

class Mint extends SimpleBuilding {
    public string $name = "MINT";

    public function translatedName(): string {
        return clienttranslate("Mint");
    }

    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        $last = $this->highestCheckedBox($playerId, $currBoxes);
        $governance = SECTIONS["GOVERNANCE"]->highestCheckedBox($playerId, $currBoxes);

        if ($last == 0) {
            if ($this->canBuild($game, $playerId) && $governance >= 2) {
                return [1];
            }
        } elseif ($last == 3) {
            if ($this->canBuild($game, $playerId) && $governance >= 5) {
                return [4];
            }
        } elseif ($last == 6) {
            if (
                $this->canBuild($game, $playerId) &&
                $governance >= 8 &&
                $this->hasSmallCrane($playerId, $currBoxes)
            ) {
                return [7];
            }
        } elseif ($last < 9 && $this->canPay($game, $playerId, [Resource::SERFS])) {
            return [$last + 1];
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
        $cost = \in_array($boxId, [1, 4, 7])
            ? [Resource::CRAFTSMEN, Resource::MATERIALS]
            : [Resource::SERFS];

        $reward = match ($boxId) {
            1, 2, 4, 5, 7, 8 => Reward::none($this->name, $boxId, $cost),
            3, 6, 9 => new Reward(
                $this->name,
                $boxId,
                [Resource::SILVER],
                ["SILVER", "INFLUENCE"],
                $cost,
            ),
        };
        return $this->checkAndPay($game, $playerId, $boxId, $pay, $cost, $reward);
    }
}

class Stables extends SimpleBuilding {
    public string $name = "STABLES";

    public function translatedName(): string {
        return clienttranslate("Stables");
    }

    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        $last = $this->highestCheckedBox($playerId, $currBoxes);
        $warcraft = SECTIONS["WARCRAFT"]->highestCheckedBox($playerId, $currBoxes);

        if ($last == 0) {
            if ($this->canBuild($game, $playerId) && $warcraft >= 3) {
                return [1];
            }
        } elseif ($last == 4) {
            if ($this->canBuild($game, $playerId) && $warcraft >= 6) {
                return [5];
            }
        } elseif (
            $last < 8 &&
            ($this->canPay($game, $playerId, [Resource::SERFS]) ||
                $this->canPay($game, $playerId, [Resource::SOLDIERS]))
        ) {
            return [$last + 1];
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
        $building = \in_array($boxId, [1, 5]);
        if (
            !$building &&
            $choice != Resource::SERFS->value &&
            $choice != Resource::SOLDIERS->value
        ) {
            throw new UserException(
                "Cost choice for Stables must be either serfs or soldiers, got $choice",
            );
        }

        $cost = $building ? [Resource::CRAFTSMEN, Resource::MATERIALS] : [Resource::from($choice)];
        $reward = match ($boxId) {
            1, 5 => Reward::boxes($this->name, $boxId, ["INFLUENCE"], $cost),
            2, 6 => Reward::resources($this->name, $boxId, [Resource::FOOD], $cost),
            3, 7 => Reward::resources($this->name, $boxId, [Resource::SILVER], $cost),
            4, 8 => Reward::resources($this->name, $boxId, [Resource::KNIGHTS], $cost),
        };
        return $this->checkAndPay($game, $playerId, $boxId, $pay, $cost, $reward);
    }
}
