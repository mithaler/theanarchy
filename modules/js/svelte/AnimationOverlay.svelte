<script module lang="ts">
  import { cubicIn } from "svelte/easing";
  import { Tween } from "svelte/motion";
  import Icon from "./Icon.wc.svelte";

  let tokens: { id: string; icon: string; pos: Tween<{ x: number; y: number }> }[] = $state([]);

  export async function flyIcon(icon: string, src: Element, dest: Element) {
    const start = src.getBoundingClientRect();
    const end = dest.getBoundingClientRect();

    const startX = start.left + start.width / 2;
    const startY = start.top + start.height / 2;
    const endX = end.left + end.width / 2;
    const endY = end.top + end.height / 2;

    const id = crypto.randomUUID();
    const pos = new Tween(
      { x: startX, y: startY },
      {
        duration: 2000,
        easing: cubicIn, // Accelerates slightly into the store
      },
    );

    // spawn the token (triggers `in:scale` pop-in)
    tokens.push({ id, icon, pos });

    // fly to the store coordinates
    await pos.set({ x: endX, y: endY });

    // remove token (triggers `out:scale` shrink-out)
    tokens = tokens.filter((t) => t.id !== id);
  }
</script>

<div class="overlay">
  {#each tokens as token (token.id)}
    <div
      class="flying-token"
      //in:scale={{ duration: 200, start: 0.2 }}
      //out:scale={{ duration: 150, start: 0.2 }}
      style:transform="translate({token.pos.current.x}px, {token.pos.current.y}px)"
    >
      <Icon name={token.icon} />
    </div>
  {/each}
</div>
