import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { BookOnline } from './BookOnline';

afterEach(cleanup);

const props = { ...BookOnline.defaults, mode: 'appointments' as const };

// Sprint 129: a booking section is never a dead end — until times can be chosen, visitors ask for one.
describe('BookOnline', () => {
  it('offers "Ask for a time" on the live site, posting to the site’s forms', () => {
    render(
      <>
        {BookOnline.render(props, {
          businessName: 'Wurk Fitness',
          editing: false,
          formAction: '/forms/quote',
        })}
      </>,
    );
    const form = screen.getByRole('form', { name: 'Ask for a time' });
    expect(form.getAttribute('action')).toBe('/forms/quote');
    expect(screen.getByLabelText('When suits you?')).toBeTruthy();
    expect(screen.getByRole('link', { name: 'contact us' }).getAttribute('href')).toBe('#contact');
  });

  it('shows the steps preview in the editor, and no form for tables or classes', () => {
    render(
      <>
        {BookOnline.render(props, { businessName: 'x', editing: true, formAction: '/forms/quote' })}
      </>,
    );
    expect(screen.queryByRole('form', { name: 'Ask for a time' })).toBeNull();
    cleanup();
    render(
      <>
        {BookOnline.render(
          { ...props, mode: 'tables' },
          { businessName: 'x', editing: false, formAction: '/forms/quote' },
        )}
      </>,
    );
    expect(screen.queryByRole('form', { name: 'Ask for a time' })).toBeNull();
  });
});
