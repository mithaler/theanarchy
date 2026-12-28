<script module lang="ts">
  interface DisplayedCard {
    playerId: string;
    cardId: number;
    face: "front" | "back";
  }
  let cards: DisplayedCard[] = $state([]);

  export async function showCard(playerId: string, cardId: number, hold: boolean) {
    const card: DisplayedCard = { playerId, cardId, face: "back" };
    cards.push(card);

    await new Promise((r) => setTimeout(r, 500));
    const item = cards.find((c) => c.cardId === cardId);
    if (item) item.face = "front";

    if (!hold) {
      await new Promise((r) => setTimeout(r, 1000));
      removeCard(playerId, cardId);
    }
  }

  export function removeCard(playerId: string, cardId: number) {
    cards = cards.filter((c) => c.playerId === playerId && c.cardId === cardId);
  }

  function playerColor(htmlColor: string): "red" | "green" | "blue" | "yellow" {
    if (htmlColor === "bc2c2c") {
      return "red";
    } else if (htmlColor === "0f507a") {
      return "blue";
    } else if (htmlColor === "bb9830") {
      return "yellow";
    } else {
      // 6e873e
      return "green";
    }
  }
</script>

<script lang="ts">
  import type { AnarchyPlayer } from "../context.svelte";
  import PlayerCard from "./cards/PlayerCard.svelte";
  const { player }: { player: AnarchyPlayer } = $props();

  const myCards = $derived(cards.filter((c) => c.playerId === player.id));
</script>

<div class="player-cards">
  {#each myCards as card (card.cardId)}
    <PlayerCard playerColor={playerColor(player.color)} face={card.face} id={card.cardId} />
  {/each}
</div>

<style lang="scss">
  .player-cards {
    display: flex;
    flex-direction: row;
    gap: 2.6cqw;
    position: relative;
    top: 0.3cqw;
    left: 4cqw;
  }
</style>
