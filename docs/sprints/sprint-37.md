# Sprint 37: Paperwork done for them

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "snap a receipt and AI files the expense; SARS-ready summaries (VAT, turnover tax, provisional tax); payslips, UIF and leave; CIPC, B-BBEE and POPIA reminders") |
| **Release** | v1.0.0-rc.7 |
| **Depends on** | Sprint 23.5 (expenses, slips read by WURK AI), Sprint 26.4 (clock-in, commission, tips, leave requests), Sprint 23 (takings and profit) |
| **Next** | Sprint 38: stock and load-shedding |

## Why

Owners lose evenings and penalties to paperwork: VAT returns built from a shoebox of slips, provisional tax estimated from memory, payslips in a spreadsheet, a CIPC annual return forgotten until the company is deregistered.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Xero, Sage Business Cloud** | Full accounting, VAT201 | Built for bookkeepers; owners rarely open them; separate subscription | Figures from what the business already records in WURK (takings, slips), in plain words, with a CSV for the accountant |
| **SimplePay, PaySpace** | South African payroll with PAYE tables | Another subscription; no link to clock-in or commission | Payslips from clocked hours, commission and tips; UIF built in; annual leave from days worked |
| **Dext, Hubdoc** | Receipt capture | Dollars; no South African VAT rules | Slips read by WURK AI, including the VAT printed on them — never more than a VAT invoice can carry |
| **Nobody** | — | CIPC, B-BBEE and POPIA dates live in owners' heads | One calendar with SARS, CIPC, B-BBEE and POPIA dates from the business's own details, reminders 7 days and 1 day before |

## Scope

### 37.1 Slips with VAT
- WURK AI reads the VAT printed on a slip (never more than 15/115 of the total); expenses take a VAT amount by hand too.

### 37.2 Tax and deadlines (Money → Tax and deadlines)
- **About your business**: VAT-registered and its category (A, B or C), staff, turnover tax, CIPC company and registration date, last B-BBEE affidavit, POPIA Information Officer.
- **Coming up** for the next 12 months: EMP201 (the 7th, or the business day before), VAT201 (last business day of the month after the period), provisional tax (31 August and end of February), CIPC annual return (30 business days after the anniversary), B-BBEE affidavit renewal (12 months), POPIA registration — each with what to do and a link to eFiling, CIPC, the dtic or the Information Regulator. **Done** marks it.
- Reminders **7 days before and the day before**, once each, to the owner's phone.
- **VAT for the last period**: takings (VAT included), output tax, expenses, input tax from slips, VAT to pay, and how many expenses have no VAT recorded. **This half of the tax year**: profit so far for the IRP6 estimate. **CSV for the accountant** with every expense.
- WURK doesn't file or calculate income tax; turnover tax shows in the calendar only when registered.

### 37.3 Payslips (Team → Payslips)
- Per person: monthly salary or hourly rate, PAYE (from SARS's tables — WURK doesn't calculate income tax), UIF on or off.
- Each month: basic pay (or clocked hours × rate) + commission + tips = gross; UIF 1% employee and 1% employer up to the ceiling (R17,712 a month since 1 June 2021; Admin can change it); net pay; **annual leave left** (BCEA: 1 day for every 17 days worked, less approved leave). Printable.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Deadlines from the business's details, on business days; CIPC +30 business days; done is kept; POPIA done updates the profile | `PaperworkTest` | Pass |
| 2 | Reminders 7 days before, once | `PaperworkTest` | Pass |
| 3 | VAT from slips, expenses without VAT counted; half-year; CSV | `PaperworkTest` | Pass |
| 4 | VAT on an expense never above 15/115 | `PaperworkTest` | Pass |
| 5 | Monthly payslip: UIF 1% each, net, leave left from days worked less approved leave | `PayslipsTest` | Pass |
| 6 | UIF capped at the ceiling; hourly pay from clocked hours; UIF off | `PayslipsTest` | Pass |
| 7 | CI green | CI | |
