<script lang="ts" module>
  import { type AnarchyPlayer } from "../context.svelte";

  // TODO: Handle other icon types, fix height
  export type Resource = keyof AnarchyPlayer;
  export type Values = Map<Resource, number>;
</script>

<script lang="ts">
  import { slide } from "svelte/transition";
  import Icon from "./Icon.svelte";
  import BgaButton from "./BgaButton.svelte";

  interface Props {
    resourceTypes: Resource[];
    confirm: (choice: Resource) => Promise<void>;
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
