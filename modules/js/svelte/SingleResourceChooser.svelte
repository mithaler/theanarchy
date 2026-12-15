<script lang="ts">
  import { slide } from "svelte/transition";
  import Icon from "./Icon.wc.svelte";
  import BgaButton from "./BgaButton.svelte";

  interface Props {
    resourceTypes: string[];
    confirm: (choice: string) => Promise<void>;
  }
  const { resourceTypes, confirm }: Props = $props();
</script>

<div transition:slide class="chooser">
  {#each resourceTypes as resource (resource)}
    <BgaButton onclick={() => confirm(resource)}>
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
</style>
