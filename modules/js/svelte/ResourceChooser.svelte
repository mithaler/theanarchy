<script lang="ts" module>
  import { SvelteMap } from "svelte/reactivity";
  import { type AnarchyPlayer } from "../context.svelte";

  // this technically allows some dumb and wrong things
  // like attackCards that I'm too lazy to fix
  export type Resource = keyof AnarchyPlayer;
  export class Values extends SvelteMap<Resource, number> {
    countSum() {
      return this.values().reduce((prev, curr) => prev + curr, 0);
    }
  }
  export type ConfirmFunc = (values: Values, addlChoice?: string) => Promise<void>;
</script>

<script lang="ts">
  import { slide } from "svelte/transition";
  import Icon from "./Icon.wc.svelte";
  import BgaButton from "./BgaButton.svelte";
  import type { Snippet } from "svelte";

  interface Props {
    resourceTypes: Resource[];
    isMaxed: (values: Values) => boolean;
    confirm: ConfirmFunc;
    player: AnarchyPlayer;
    confirmComponent?: Snippet<[Values, ConfirmFunc]>;
    limitByPlayerInventory?: boolean;
  }
  const {
    resourceTypes,
    isMaxed,
    confirm,
    player,
    confirmComponent,
    limitByPlayerInventory = true,
  }: Props = $props();
  const values: Values = new Values();
  const maxed = (resource: Resource) =>
    isMaxed(values) ||
    (limitByPlayerInventory && (values.get(resource) || 0) >= player[resource]);
</script>

<div transition:slide class="flex-row">
  <div class="flex-column">
    {#each resourceTypes as resource (resource)}
      {const value = $derived(values.get(resource) || 0)}
      <div class="flex-row {resource}">
        <BgaButton
          color="blue"
          disabled={value < 1}
          onclick={() => values.set(resource, value - 1)}
        >
          <svg
            width="1em"
            height="1em"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            style="vertical-align: -0.125em;"
          >
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
        </BgaButton>
        <Icon name={resource} />: {value}
        <BgaButton
          color="blue"
          disabled={maxed(resource)}
          onclick={() => values.set(resource, value + 1)}
        >
          <svg
            width="1em"
            height="1em"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            style="vertical-align: -0.125em;"
          >
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
        </BgaButton>
      </div>
    {/each}
  </div>
  {#if confirmComponent}
    {@render confirmComponent(values, confirm)}
  {:else}
    <div class="confirm">
      <BgaButton color="blue" disabled={!maxed} onclick={() => confirm(values)}>
        {_("Confirm")}
      </BgaButton>
    </div>
  {/if}
</div>

<style lang="scss">
  .flex-row {
    display: flex;
    flex-direction: row;
    justify-content: center;
    align-items: center;
  }
  .flex-column {
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .clickable {
    cursor: pointer;
  }
</style>
