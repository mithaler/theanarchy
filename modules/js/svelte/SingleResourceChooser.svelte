<script lang="ts">
  import { slide } from "svelte/transition";
  import Icon from "./Icon.wc.svelte";
  import BgaButton from "./BgaButton.svelte";

  interface Props {
    resourceTypes: string[];
    confirm: (choice: string) => Promise<void>;
    withArrow?: boolean;
    disabled?: () => boolean;
  }
  const { resourceTypes, confirm, withArrow = false, disabled }: Props = $props();
</script>

<div transition:slide class="chooser">
  {#if withArrow}
    <div class="resource-label">→</div>
  {/if}
  {#each resourceTypes as resource (resource)}
    <BgaButton disabled={disabled ? disabled() : false} onclick={() => confirm(resource)}>
      <Icon name={resource} />
    </BgaButton>
  {/each}
</div>

<style lang="scss">
  .chooser {
    display: flex;
    flex-direction: row;
    justify-content: center;
    align-items: center;
    margin: 10px 0;
  }

  .resource-label {
    font-size: 200%;
  }
</style>
