<script lang="ts">
  import { slide } from "svelte/transition";
  import { type AnarchyPlayer } from "../context.svelte";
  import Castle from "./Castle.svelte";

  const { me, visible }: { me: AnarchyPlayer; visible: boolean } = $props();
</script>

{#if me && visible}
  <div class="attack-handler" transition:slide>
    <div class="attack-handler-castle">
      <Castle mode="attack-handler" player={me} isMe />
    </div>
  </div>
{/if}

<style lang="scss">
  .attack-handler {
    width: 100%;
    display: flex;
    justify-content: center;
  }

  .attack-handler-castle {
    width: 500px;
  }
</style>
