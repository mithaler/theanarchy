<script lang="ts">
  import type { Snippet } from "svelte";
  import { slide } from "svelte/transition";

  interface Props {
    header: string;
    color?: string;
    children: Snippet;
  }
  const { header, color, children }: Props = $props();
</script>

<div class="table-area" style:--area-color={color} transition:slide>
  <h2 class="table-area-header">{header}</h2>
  <div class="content">{@render children()}</div>
</div>

<style lang="scss">
  .table-area {
    margin: 1em 0;
    background-color: color-mix(in srgb, var(--area-color, white) 40%, transparent);
    border-radius: 10px;
    padding-bottom: 10px;
  }
  .table-area-header {
    color: var(--area-color, black);
    display: inline-block;
    position: relative;
    left: 0.5em;
    top: -1em;
    background-color: rgba(255, 255, 255, 0.7);
    padding: 0 0.5em;
    border-radius: 10px;
  }
  .content {
    margin: -1em 0.5em 1em 0.5em;
  }
</style>
