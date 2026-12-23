<script module lang="ts">
  import { cubicIn } from "svelte/easing";
  import Icon from "./Icon.wc.svelte";
  import { scale } from "svelte/transition";

  let tokens: { id: string; icon: string; x: number; y: number }[] = $state([]);

  function center(elem: Element) {
    const rect = elem.getBoundingClientRect();
    return {
      x: rect.left + rect.width / 2,
      y: rect.top + rect.height / 2,
    };
  }

  export async function flyIcon(icon: string, src: Element, dest: Element) {
    const id = crypto.randomUUID();
    const initial = center(src);
    const token = $state({
      id,
      icon,
      x: initial.x,
      y: initial.y,
    });

    tokens.push(token);

    const holdDuration = 400;
    const flyDuration = 1000;
    const startTime = performance.now();

    // animation that moves and stays aligned with the viewport
    function frame(now: number) {
      const elapsed = now - startTime;

      const start = center(src);
      const end = center(dest);

      if (elapsed < holdDuration) {
        // initially appearing. lock to the viewport, schedule the next frame
        token.x = start.x;
        token.y = start.y;
        requestAnimationFrame(frame);
      } else if (elapsed < holdDuration + flyDuration) {
        // interpolate current position based on viewport, schedule next frame
        const progress = (elapsed - holdDuration) / flyDuration;
        const t = cubicIn(progress);

        token.x = start.x + (end.x - start.x) * t;
        token.y = start.y + (end.y - start.y) * t;
        requestAnimationFrame(frame);
      } else {
        // disappearing. stay locked to viewport and remove the token
        token.x = end.x;
        token.y = end.y;
        tokens = tokens.filter((t) => t.id !== id);
      }
    }

    // schedule first frame
    requestAnimationFrame(frame);
  }
</script>

<div class="overlay">
  {#each tokens as token (token.id)}
    <div
      class="flying-token"
      in:scale={{ duration: 150, start: 0.2 }}
      out:scale={{ duration: 200, start: 0.2 }}
      style:transform="translate({token.x}px, {token.y}px)"
    >
      <Icon name={token.icon} />
    </div>
  {/each}
</div>

<style lang="scss">
  .overlay {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 9999;
  }
  .flying-token {
    position: absolute;
    top: 0;
    left: 0;
    margin-left: -1rem;
    margin-top: -1rem;
    width: 2rem;
    height: 2rem;
    display: grid;
    place-items: center;
    font-size: 1.5rem;
    will-change: transform;
  }
</style>
