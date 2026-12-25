<script lang="ts">
  import Checkbox, { getState } from "../Checkbox.svelte";
  import { ids, type SectionProps } from "./utils.svelte";
  const { isMe, player, checkedBoxes, availableBoxes }: SectionProps = $props();
</script>

<div class="chapels">
  {#each ids(3) as cpl (cpl)}
    <div class="chapel">
      {#each ids(5) as key (key)}
        {const id = $derived((cpl - 1) * 5 + key)}
        <div class="chapel-box chapel-box-{key}">
          <Checkbox
            playerId={player.id}
            section="CHAPEL"
            boxId={id}
            state={getState(id, isMe, checkedBoxes, availableBoxes)}
            width={key == 5 ? "59px" : undefined}
          />
        </div>
      {/each}
    </div>
  {/each}
</div>

<style lang="scss">
  .chapels {
    display: flex;
    flex-direction: column;
    position: absolute;
    left: 223px;
    top: 307px;
  }

  .chapel {
    position: relative;
    height: 77px;
  }

  .chapel-box {
    position: absolute;
  }

  .chapel-box-1 {
    left: 148px;
  }

  .chapel-box-2,
  .chapel-box-3,
  .chapel-box-4 {
    top: 24px;
  }

  .chapel-box-2 {
    left: 36px;
  }

  .chapel-box-3 {
    left: 92px;
  }

  .chapel-box-4 {
    left: 148px;
  }

  .chapel-box-5 {
    top: 46.5px;
    left: 90px;
  }
</style>
