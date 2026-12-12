<script lang="ts">
  import { Spring } from "svelte/motion";
  import { getCheckedBoxes, type AnarchyPlayer } from "../context.svelte";
  const { player }: { player: AnarchyPlayer } = $props();
  const highest = $derived(
    Math.max(0, ...getCheckedBoxes(player, "CASTLE ATTACK")),
  );

  const offset = Spring.of(() => (highest > 0 ? 87 + (highest - 1) * 102 : 0), {
    stiffness: 0.05,
    damping: 0.4,
  });
</script>

<div
  class="tent"
  style:background-color="#{player.color}"
  style:left="{offset.current}px"
></div>

<style lang="scss">
  .tent {
    position: relative;
    z-index: 3;
    width: 20px;
    height: 20px;
    border-radius: 10px;
    box-shadow: inset 0px 0px 6px 1px rgba(0, 0, 0, 1);
  }
</style>
