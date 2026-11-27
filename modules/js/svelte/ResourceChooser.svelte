<script lang="ts" module>
  import { SvelteMap } from "svelte/reactivity";
  import { type AnarchyPlayer } from "../context.svelte";

  // this technically allows some dumb and wrong things
  // like attackCards that I'm too lazy to fix
  export type Resource = keyof AnarchyPlayer;
  export type Values = Map<Resource, number>;
</script>

<script lang="ts">
  import { slide } from "svelte/transition";
  import Icon from "./Icon.svelte";

  interface Props {
    resourceTypes: Resource[];
    isMaxed: (values: Values) => boolean;
    confirm: (values: Values) => Promise<void>;
  }
  const { resourceTypes, isMaxed, confirm }: Props = $props();
  const values: Values = new SvelteMap<Resource, number>();
  const maxed = $derived(isMaxed(values));
</script>

<div transition:slide class="chooser">
  {#each resourceTypes as resource (resource)}
    {const value = $derived(values.get(resource) || 0)}
    <div class="resource {resource}">
      <button
        class="button"
        disabled={value < 1}
        onclick={() => values.set(resource, value - 1)}
      >
        -
      </button>
      <Icon name={resource} />: {value}
      <button
        class="button"
        disabled={maxed}
        onclick={() => values.set(resource, value + 1)}
      >
        +
      </button>
    </div>
  {/each}
  <div class="confirm">
    <button
      class={["button", { clickable: maxed }]}
      disabled={!maxed}
      onclick={() => confirm(values)}
    >
      Confirm
    </button>
  </div>
</div>

<style lang="scss">
  .chooser {
    display: flex;
    flex-direction: row;
    justify-content: center;
  }
  .confirm {
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .clickable {
    cursor: pointer;
  }
</style>
