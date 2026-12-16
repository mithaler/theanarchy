<script module lang="ts">
  export interface PlayerBoardProps {
    player: AnarchyPlayer;
    isMe: boolean;
  }
</script>

<script lang="ts">
  import PlayerSheets from "./PlayerSheets.svelte";
  import PlayerAttackBoard from "./PlayerAttackBoard.svelte";
  import type { AnarchyPlayer } from "../context.svelte";
  const props: PlayerBoardProps = $props();
</script>

<div class="player-area" style:--player-color="#{props.player.color}">
  <h2 class="player-name">{props.player.name}</h2>
  <div class="player-meta">
    <PlayerAttackBoard {...props} />
  </div>
  <PlayerSheets {...props} />
</div>

<style lang="scss">
  .player-meta {
    margin-top: -1em;
    margin-bottom: 1ch;
  }
  .player-area {
    margin: 1em 0;
    background-color: color-mix(in srgb, var(--player-color) 40%, transparent);
    border-radius: 10px;
    padding-bottom: 10px;
  }
  .player-name {
    color: var(--player-color);
    display: inline-block;
    position: relative;
    left: 0.5em;
    top: -1em;
    background-color: rgba(255, 255, 255, 0.7);
    padding: 0 0.5em;
    border-radius: 10px;
  }
</style>
