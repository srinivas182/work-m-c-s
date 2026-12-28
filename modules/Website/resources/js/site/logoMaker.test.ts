import { describe, expect, it } from 'vitest';
import { initials, logoColours, onColour } from './logoMaker';

// Sprint 139: the logo maker's pieces.
describe('logo maker', () => {
  it('takes the initials from the business name, skipping small words', () => {
    expect(initials('Glow Hair Studio')).toBe('GH');
    expect(initials('The Fig Tree House')).toBe('FT');
    expect(initials('mvelo')).toBe('M');
    expect(initials('Ndlovu & Sons (Pty) Ltd')).toBe('NS');
    expect(initials('   ')).toBe('•');
  });

  it('puts readable text on any colour', () => {
    expect(onColour('#9D174D')).toBe('#FFFFFF');
    expect(onColour('#F4D35E')).toBe('#111111');
  });

  it('finds the colours a logo is made of, most used first, without paper and ink', () => {
    const px = (r: number, g: number, b: number, a = 255, n = 1) =>
      Array.from({ length: n }, () => [r, g, b, a]).flat();
    const data = new Uint8ClampedArray([
      ...px(157, 23, 77, 255, 30), // brand pink
      ...px(244, 211, 94, 255, 10), // gold
      ...px(255, 255, 255, 255, 50), // paper
      ...px(5, 5, 5, 255, 40), // ink
      ...px(0, 200, 0, 0, 90), // transparent
    ]);
    expect(logoColours(data)).toEqual(['#9D174D', '#F4D35E']);
  });
});
