<?php

use Bga\GameFramework\UserException;
use BGA\Games\theanarchy\PlayerAttackCard;
use const BGA\Games\theanarchy\Boxes\SECTIONS;

use BGA\Games\theanarchy\Game;
use BGA\Games\theanarchy\Resource;
use BGA\Games\theanarchy\Boxes\BoxType;
use BGA\Games\theanarchy\Boxes\Reward;

const COST = [Resource::SILVER];

/**
 * ID scheme:
 * BASE clickable boxes are 1-6 (the ones that give you knowledege).
 * KNOWLEDGE clickable boxes are 7-11.
 */
class Spies extends BoxType {
    public string $name = "SPIES";

    public function translatedName(): string {
        return clienttranslate("Spies");
    }

    public function validBoxes(Game $game, int $playerId, array $currBoxes): array {
        $last = $this->highestCheckedBox($playerId, $currBoxes, ignoreAbove: 6);
        $governance = SECTIONS["GOVERNANCE"]->highestCheckedBox($playerId, $currBoxes);

        $out = [];
        if ($last < 6 && $this->canPay($game, $playerId, COST)) {
            if ($last % 2 == 1) {
                $out[] = $last + 1;
            } elseif ($last === 0 && $governance >= 1) {
                $out[] = 1;
            } elseif ($last === 2 && $governance >= 6) {
                $out[] = 3;
            } elseif ($last === 4 && $governance >= 9) {
                $out[] = 5;
            }
        }

        // does the player have knowledge available?
        if ($last > 1) {
            // already checked knowledge IDs
            $checkedAboveSix = array_map(
                fn($box) => $box->boxId,
                array_filter(
                    $currBoxes,
                    fn($box) => $box->section === $this->name && $box->boxId > 6,
                ),
            );
            if (\count($checkedAboveSix) < 5) {
                // does anyone have face-down attack cards?
                $query = "SELECT card_id, card_location_arg AS player_id
                    FROM attack_card
                    WHERE card_location = 'hand' AND state = 'hidden'";

                // if already maxed out helping others, limit to player's own hidden attack cards
                if ($this->maxedHelpingOtherPlayers($game, $playerId)) {
                    $query .= " AND card_location_arg = $playerId";
                }

                $hiddenCards = Game::getObjectListFromDB($query);
                if (\count($hiddenCards) > 0) {
                    if ($last >= 2) {
                        $out = [...$out, ...array_diff([7], $checkedAboveSix)];
                    }
                    if ($last >= 4) {
                        $out = [...$out, ...array_diff([8, 9], $checkedAboveSix)];
                    }
                    if ($last >= 6) {
                        $out = [...$out, ...array_diff([10, 11], $checkedAboveSix)];
                    }
                }
            }
        }

        return $out;
    }

    private function maxedHelpingOtherPlayers(Game $game, int $playerId): bool {
        return $game->resources(Resource::OTHER_PLAYER_SPIES)->get($playerId) >= 3;
    }

    private function revealCard(Game $game, ?string $choice, int $meId, Reward &$reward) {
        if ($choice === null) {
            throw new UserException("Must choose a card to reveal");
        }

        $choices = explode(",", $choice);
        if (\count($choices) !== 2) {
            throw new UserException("Invalid choice");
        }
        $targetPlayerId = (int) $choices[0];
        $pos = (int) $choices[1];
        $myCard = $meId === $targetPlayerId;

        if (!$myCard && $this->maxedHelpingOtherPlayers($game, $meId)) {
            throw new UserException("You've already helped other players 3 times!");
        }

        // look up the card and make sure it's real
        $card = Game::getObjectFromDB(
            "SELECT * FROM attack_card
            WHERE card_location_arg = $targetPlayerId AND position = $pos AND state = 'hidden'",
        );
        if ($card === null) {
            throw new UserException("Invalid card choice");
        }

        // mark it visible
        Game::DbQuery(
            "UPDATE attack_card
            SET state = 'visible'
            WHERE card_location_arg = $targetPlayerId AND position = $pos",
        );

        $game->notify->all(
            "spyAttackCard",
            $myCard
                ? clienttranslate('${player_name} reveals one of his own attack cards')
                : clienttranslate(
                    '${player_name} reveals one of ${targetPlayerName}\'s attack cards',
                ),
            [
                ...$game->playerNotifArgs($meId),
                "targetPlayerName" => $game->getPlayerNameById($targetPlayerId),
                "targetPlayerId" => $targetPlayerId,
                "position" => $pos,
                "attack" => $game->attackRepr(
                    PlayerAttackCard::fromCardArray($card),
                    $targetPlayerId,
                    true,
                ),
            ],
        );

        if (!$myCard) {
            $reward->boxes = ["BRAVERY" => null];
            $game->resources(Resource::OTHER_PLAYER_SPIES)->inc($meId, 1);
        }
    }

    public function check(
        Game $game,
        int $playerId,
        ?int $boxId = null,
        bool $pay = true,
        ?string $choice = null,
    ): ?Reward {
        if ($boxId >= 7) {
            // knowledge; reveals a card, cannot be undone
            $reward = Reward::none($this->name, $boxId, COST, undoable: false);
            $this->revealCard($game, $choice, $playerId, $reward);
        } elseif ($boxId % 2 === 1) {
            $reward = Reward::none($this->name, $boxId, COST);
        } elseif ($boxId % 2 === 0) {
            $reward = Reward::boxes($this->name, $boxId, ["INFLUENCE"], COST);
        }
        return $this->checkAndPay($game, $playerId, $boxId, $pay, COST, $reward);
    }
}
