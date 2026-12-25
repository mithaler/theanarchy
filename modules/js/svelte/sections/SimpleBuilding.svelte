<script lang="ts">
  import Checkbox, { getState, type ChoiceFunc } from "../Checkbox.svelte";
  import { basicChoice, ids, type SectionProps } from "./utils.svelte";

  interface Props extends SectionProps {
    section: "KEEP" | "MINT" | "STABLES";
  }
  const { section, player, checkedBoxes, availableBoxes, isMe }: Props = $props();

  const length = $derived({ KEEP: 12, MINT: 9, STABLES: 8 }[section]);

  const leadershipChoice = (doCheck: ChoiceFunc) =>
    basicChoice(
      _("${you} must choose a reward"),
      ["WARCRAFT", "WORSHIP", "ENTERTAINMENT"],
      (choice: string) => doCheck(choice),
    );
  const resourceChoice = (doCheck: ChoiceFunc) =>
    basicChoice(
      _("${you} must choose a reward"),
      ["silver", "food", "materials"],
      (choice: string) => doCheck(choice),
    );
  const keepChoiceFunc = (id: number) => {
    if (id === 4) return leadershipChoice;
    else if ([3, 7, 11].includes(id)) return resourceChoice;
    return undefined;
  };
  const stableChoiceFunc = (id: number) => {
    if (![1, 5].includes(id)) {
      return (doCheck: ChoiceFunc) =>
        basicChoice(_("${you} must choose what to pay"), ["serfs", "soldiers"], (choice: string) =>
          doCheck(choice),
        );
    }
  };

  function keepWidth(id: number): string | undefined {
    if (id === 4) return "94px";
    else if (id === 8) return "60px";
    else if (id === 12) return "76px";
  }
  function mintWidth(id: number): string | undefined {
    if ([3, 6, 9].includes(id)) {
      return "57px";
    }
    return undefined;
  }
  function build(id: number): string | undefined {
    if (section === "KEEP") {
      return { 1: "small-build", 5: "medium-build", 9: "large-build" }[id];
    } else if (section === "MINT") {
      return { 1: "small-build", 4: "medium-build", 7: "large-build" }[id];
    } else if (section === "STABLES") {
      return { 1: "small-build", 5: "medium-build" }[id];
    }
    return undefined;
  }
</script>

<div class={["simple-building", section.toLowerCase()]}>
  {#each ids(length) as id (id)}
    <div class={["box-wrapper", `box-wrapper-${id}`, build(id)]}>
      <Checkbox
        playerId={player.id}
        {section}
        boxId={id}
        state={getState(id, isMe, checkedBoxes, availableBoxes)}
        click={section === "KEEP"
          ? keepChoiceFunc(id)
          : section === "STABLES"
            ? stableChoiceFunc(id)
            : undefined}
        width={section === "KEEP" ? keepWidth(id) : section === "MINT" ? mintWidth(id) : undefined}
      />
    </div>
  {/each}
</div>

<style lang="scss">
  .simple-building {
    display: flex;
    position: relative;
    left: 236px;
  }

  .box-wrapper {
    margin-right: 2px;
  }

  .small-build,
  .medium-build,
  .large-build {
    position: relative;
    bottom: 24px;
  }
  .small-build {
    left: 139px;
  }
  .medium-build {
    left: 149px;
  }
  .large-build {
    left: 149px;
  }

  .keep {
    bottom: 23.5px;

    .box-wrapper-4 {
      margin-right: 22.5px;
    }
    .box-wrapper-8 {
      margin-right: 66px;
    }
  }

  .mint {
    bottom: -14px;

    .box-wrapper-3 {
      margin-right: 80px;
    }
    .box-wrapper-6 {
      margin-right: 88px;
    }
  }

  .simple-building.stables {
    top: 158.5px;
    left: 235.5px;

    .medium-build {
      left: 148px;
    }

    .box-wrapper-2 {
      margin-left: 17px;
    }
    .box-wrapper-4 {
      margin-right: 73px;
    }
    .box-wrapper-6 {
      margin-left: 26px;
    }
  }
</style>
