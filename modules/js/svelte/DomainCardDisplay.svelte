<script module lang="ts">
  export interface DisplayedCard {
    cardId: number;
    face: "front" | "back";
  }

  export async function showCard(playerId: number, cardId: number, hold: boolean) {
    const card: DisplayedCard = { cardId, face: "back" };
    ctx.data!.players[playerId].domainCards.push(card);

    await new Promise((r) => setTimeout(r, 500));
    const item = ctx.data!.players[playerId].domainCards.find((c) => c.cardId === cardId);
    if (item) item.face = "front";

    if (!hold) {
      await new Promise((r) => setTimeout(r, 5000));
      removeCard(playerId, cardId);
    }
  }

  export function removeCard(playerId: number, cardId: number) {
    ctx.data!.players[playerId].domainCards = ctx.data!.players[playerId].domainCards.filter(
      (c) => c.cardId !== cardId,
    );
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
  import { flip } from "svelte/animate";

  import { ctx, type AnarchyPlayer } from "../context.svelte";
  import DomainCard from "./cards/DomainCard.svelte";
  const { player }: { player: AnarchyPlayer } = $props();

  const myCards = $derived(player.domainCards);
</script>

<div class="player-cards">
  {#each myCards as card (card.cardId)}
    <div animate:flip={{ duration: 300 }}>
      <DomainCard playerColor={playerColor(player.color)} face={card.face} id={card.cardId} />
    </div>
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
