<script lang="ts">
  import type { AnarchyContext } from "../context.svelte";
  import AttackHandler from "./AttackHandler.svelte";
  import MainBoard from "./MainBoard.svelte";
  import PathCardSelector from "./PathCardSelector.svelte";
  import PlayerBoard from "./PlayerArea.svelte";

  const { ctx }: { ctx: AnarchyContext } = $props();
  const meId = $derived(ctx.bga!.players.getCurrentPlayerId());
  const players = $derived(ctx.data!.players);
  const me = $derived(players[meId]);
</script>

<div class="table">
  <PathCardSelector />
  <MainBoard {ctx} />

  <!-- Show current player first -->
  {#if me}
    <AttackHandler {me} visible={ctx.attackHandler} />
    <PlayerBoard player={me} isMe={true} />
  {/if}
  {#each Object.values(players).filter((p) => p.id != meId.toString()) as player (player.id)}
    <PlayerBoard {player} isMe={false} />
  {/each}
</div>

<style lang="scss">
  @import url("https://fonts.googleapis.com/css2?family=Manufacturing+Consent&family=Young+Serif&family=Rock+Salt&display=swap");

  :global(:root) {
    // 1200 is the max width of a row for now we're going with
    --px: calc(100cqw / 1200);
  }

  :global(.blackletter) {
    font-family: "Manufacturing Consent", system-ui;
    font-weight: 400;
    font-style: normal;
  }
  :global(.game-text) {
    font-family: "Young Serif", serif;
    font-weight: 400;
    font-style: normal;
    font-variant-caps: all-small-caps;
  }
  :global(.handwritten) {
    font-family: "Rock Salt", cursive;
    font-weight: 600;
    font-size: small;
  }
</style>
