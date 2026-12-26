<script module lang="ts">
  import PathCard from "./cards/PathCard.svelte";
  import { ctx } from "../context.svelte";
  import TableArea from "./TableArea.svelte";
  import { flip } from "svelte/animate";
  import { fade } from "svelte/transition";

  export const state: { cards?: string[] } = $state({});
  const onclick = $derived(
    state.cards && ctx.bga?.players.isCurrentPlayerActive()
      ? (cardId: string) => {
          ctx.bga!.actions.performAction("actChoosePathCard", { cardId });
        }
      : undefined,
  );
</script>

{#if state.cards}
  <TableArea header={_("Path Cards")}>
    <div class="path-card-selector">
      {#each state.cards as card (card)}
        <div animate:flip={{ duration: 300 }} out:fade={{ duration: 200 }}>
          <PathCard id={card} {onclick} />
        </div>
      {/each}
    </div>
  </TableArea>
{/if}

<style lang="scss">
  .path-card-selector {
    max-width: 1200px;
    width: 100%;
    display: flex;
    flex-direction: row;
    justify-content: space-evenly;
  }
</style>
