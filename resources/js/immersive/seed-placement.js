/**
 * Where the About chapter's seed of light goes on wide screens: centred in the free margin right of the panel, shrunk
 * so even its stray particles stay out of the text and figures. Too little margin: it fades out.
 * x is in clip space (-1..1); used by the shader in ./scene.js.
 */
export function seedPlacement(width, height, cardRight) {
    const free = width - cardRight;
    // The shape's full radius (3.2 world units) is about 0.59 of the screen height at the About camera.
    const scale = Math.min(1, Math.max(0, free / 2 - 8) / (0.59 * height));

    return { x: 1 - free / width, scale, alpha: free < 80 ? 0 : 0.35 };
}
