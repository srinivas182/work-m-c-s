import { describe, expect, it } from 'vitest';
import { messageFor, unseen } from './never-silent';

describe('never silent (115.3)', () => {
  it('says what a problem not shown next to a field was', () => {
    const errors = { name: 'Enter a name.', branch_id: 'Choose a branch that is still open.' };
    expect(unseen(errors, 'New service\nEnter a name.\nSave')).toEqual([
      'Choose a branch that is still open.',
    ]);
    expect(unseen(errors, 'Enter a name. Choose a branch that is still open.')).toEqual([]);
  });

  it('puts server answers in plain words', () => {
    expect(messageFor(413)).toContain('too big');
    expect(messageFor(502)).toContain('on our side');
    expect(messageFor(429)).toContain('wait a minute');
  });
});
