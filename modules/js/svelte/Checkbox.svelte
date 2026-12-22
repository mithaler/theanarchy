<script module lang="ts">
  import { SvelteMap } from "svelte/reactivity";
  import { checkBox, ctx } from "../context.svelte";
  import type { Attachment } from "svelte/attachments";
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

  export const checkboxes: SvelteMap<string, Element> = new SvelteMap();
</script>

<script lang="ts">
  interface Props {
    playerId: string;
    section: string;
    boxId: number;
    state: State;
    type?: string; // TODO remove this and move this class logic out
    click?: (doCheck: ChoiceFunc) => void;
    restoreState?: () => void;

    width?: string;
  }
  const { playerId, section, boxId, state, type, click, width, restoreState }: Props = $props();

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

  const register: Attachment = (node: Element) => {
    const key = `${playerId}-${section}-${boxId}`;
    checkboxes.set(key, node);
    return () => checkboxes.delete(key);
  };
</script>

<button
  type="button"
  {@attach register}
  {style}
  class={["checkbox", state, type]}
  title={`${section} ${boxId}`}
  {onclick}
>
  {#if state === "checked"}
    <div class="check"></div>
  {/if}
</button>

<style lang="scss">
  .checkbox {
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

  .check {
    &::after {
      content: "✕";
      font-size: 30px;
      font-weight: bold;
    }
  }
</style>
