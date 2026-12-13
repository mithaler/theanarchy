<script lang="ts">
  const ZOOM_KEY = "theanarchy_zoom";

  import { Spring } from "svelte/motion";
  import type { AnarchyContext } from "../context.svelte";
  import AttackHandler from "./AttackHandler.svelte";
  import MainBoard from "./MainBoard.svelte";
  import PathCardSelector from "./PathCardSelector.svelte";
  import PlayerBoard from "./PlayerArea.svelte";
  import Zoomer from "./Zoomer.svelte";

  const { ctx }: { ctx: AnarchyContext } = $props();
  const meId = $derived(ctx.bga!.players.getCurrentPlayerId());
  const players = $derived(ctx.data!.players);
  const me = $derived(players[meId]);

  let zoom: number = $state(parseFloat(localStorage.getItem(ZOOM_KEY) || "1"));
  $effect(() => {
    localStorage.setItem(ZOOM_KEY, zoom.toString());
    ctx.bga?.gameui.onScreenWidthChange();
  });

  // I don't know if I like this animation, but it seems to work?
  // It's easy to change back: just rip it out and replace all the styles with `style:zoom`.
  const zoomSpring = Spring.of(() => zoom, { stiffness: 0.08, damping: 0.4 });
</script>

<Zoomer bind:zoom />
<div
  class="table"
  style:scale={zoomSpring.current}
  style:width="{100 / zoomSpring.current}%"
  style:min-height="{100 / zoomSpring.current}vh"
  style:transform-origin="top left"
>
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
  @import url("https://fonts.googleapis.com/css2?family=Manufacturing+Consent&family=Young+Serif&display=swap");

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
</style>
