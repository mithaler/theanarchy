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
  import TableArea from "./TableArea.svelte";
  const props: PlayerBoardProps = $props();
</script>

<TableArea header={props.player.name} color="#{props.player.color}">
  <div class="player-meta">
    <PlayerAttackBoard {...props} />
  </div>
  <PlayerSheets {...props} />
</TableArea>
