import { describe, expect, it } from 'vitest';
import { prefilled } from './Owed';

// Sprint 144: "Send a quote" from an enquiry opens the new-quote form filled in.
describe('new quote from an enquiry', () => {
  it('fills in the customer, the line and the estimate, and makes it a quote', () => {
    expect(
      prefilled(
        '?new=quote&name=Sipho%20Ndlovu&phone=0825550101&email=s%40x.co&line=Geyser&amount=6480',
      ),
    ).toEqual({
      customer_name: 'Sipho Ndlovu',
      customer_phone: '0825550101',
      customer_email: 's@x.co',
      line: 'Geyser',
      unit: 6480,
      quote: true,
    });
    expect(prefilled('')).toEqual({
      customer_name: '',
      customer_phone: '',
      customer_email: '',
      line: '',
      unit: '',
      quote: false,
    });
  });
});
