<script module lang="ts">
  import { draw } from "svelte/transition";
  import { checkBox, ctx } from "../context.svelte";
  import FlyingTokenAnchor from "./FlyingTokenAnchor.svelte";
  export type State = "checked" | "available" | "unavailable" | "unclickable";
  export function getState(
    id: number,
    isMe: boolean,
    checkedBoxes: number[],
    availableBoxes: number[] | null,
  ): State {
    return checkedBoxes.includes(id)
      ? "checked"
      : !ctx.locked && availableBoxes && availableBoxes.includes(id)
        ? "available"
        : isMe
          ? "unavailable"
          : "unclickable";
  }

  /**
   * A function, bound to a specific checkbox, which checks that box with the
   * given player choices set.
   */
  export type ChoiceFunc = (choice?: string) => Promise<void>;
</script>

<script lang="ts">
  interface Props {
    playerId: string;
    section: string;
    boxId: number;
    state: State;
    type?: string; // TODO remove this and move this class logic out
    click?: (doCheck: ChoiceFunc) => void;
    writtenValue?: string;
    restoreState?: () => void;

    width?: string;
  }
  const { playerId, section, boxId, state, type, click, width, writtenValue, restoreState }: Props =
    $props();

  const onclick = $derived.by(() => {
    if (state === "available") {
      if (click) {
        return (evt: Event) => {
          evt.preventDefault();
          click(async (costChoice) => {
            await checkBox(section, boxId, costChoice);
            if (restoreState) restoreState();
          });
        };
      }
      return (evt: Event) => {
        evt.preventDefault();
        checkBox(section, boxId);
      };
    }
    return null;
  });

  const style = $derived(width ? `width: ${width}` : undefined);
</script>

<button
  type="button"
  {style}
  class={["checkbox", state, type]}
  title={`${section} ${boxId}`}
  {onclick}
>
  <FlyingTokenAnchor id="{playerId}-{section}-{boxId}" />
  {#if state === "checked" && writtenValue}
    <span class="handwritten">{writtenValue}</span>
  {:else if state === "checked"}
    <svg
      viewBox="0 0 18 18"
      width="100%"
      height="100%"
      preserveAspectRatio="none"
      aria-hidden="true"
    >
      <path
        d="M2.1 2.2 C4.7 0.9 5.4 4.9 8.2 2.8 S12.4 1.3 15.7 2.5
       C17.5 3.6 15.4 5.5 12.5 4.8 S7.2 3.2 4 5.4
       C1.3 7.2 5 8.5 8.8 6.4 S14.4 5.7 16.1 8
       C17.6 9.8 13.6 10.6 10.5 8.5 S4.3 7.5 2 9.8
       C0.8 11.3 4.7 12.5 8 10.2 S13.6 8.9 15.8 11.2
       C17.5 13.1 13.5 14.3 10.6 12.1 S5.4 10.3 3.3 13
       C1.9 14.9 6.4 16.1 9 13.8 S14.3 12.6 16.4 14.7
       C17.8 16.2 13.5 17.1 11.2 15.2 S5.2 13 2.1 16.1
       C1.3 17.4 5.9 16.9 8.2 16.2"
        fill="none"
        stroke="currentColor"
        stroke-width="2.5"
        stroke-linecap="round"
        stroke-linejoin="round"
        vector-effect="non-scaling-stroke"
        in:draw
      />
    </svg>
  {/if}
</button>

<style lang="scss">
  .checkbox {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    width: 18px;
    height: 18px;
  }

  .production {
    margin-right: 3px;
  }

  .tactics-use {
    margin-right: -2px;
  }

  .available {
    cursor: pointer;
    box-shadow: 0px 0px 6px 5px rgba(255, 46, 46, 0.9);
  }

  .unavailable {
    background-color: lightgray;
    opacity: 0.6;
  }
</style>
