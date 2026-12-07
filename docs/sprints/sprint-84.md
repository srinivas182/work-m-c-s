# Sprint 84 — WURK asks the questions, plans, house rules (7 Dec 2026)

**WURK asks the questions**

When Ask WURK needs details before it can do something, it asks **one short question** and offers 2 to 5 answers to
**tap**. The owner can also say or type another answer. For example:

> Owner: “Let's do a December special.” → WURK: “Which service?” [Braids] [Nails] [All services]

The answers come back as `choices` from `/_assistant/ask` and show only under the latest answer.

**One-approval plans**

A bigger job is one **plan** of 2 to 5 steps, each an ordinary Ask WURK change. For example, a special: a website
banner (`change_website`), a discount code (`create_coupon`), a message to regulars (`draft_campaign`) and a post
(`write_post`).

- Every step is previewed as usual and listed in order (“1. … 2. …”). The first step's preview link is offered.
- The owner approves once. The steps run in order; **if one can't be done, the ones before are undone**, and the owner
  is told which step and why. It's all or nothing.
- **Undo** undoes every step, last first.
- Each step still needs the person's own permission and the business's package. A plan with a step they can't do isn't
  offered.

How it works: `PlanTool` (`_plan`), built from the tools this person may use. The assistant puts `"plan": […]` instead
of `"tool"`.

**House rules**

Things the business always wants kept to, such as “We never discount on Saturdays” or “Always sign off with ‘Hi
lovely’”.

- To add one, say “remember that…” (`remember_rule`, a normal change with undo), or use **House rules WURK keeps to**
  at the bottom of Ask WURK.
- Everyone who uses Ask WURK can see them. Changing them needs the new permission “Set the house rules WURK AI keeps to”
  (`assistant.rules`). There are at most 20 rules, of up to 200 characters each.
- **Every WURK AI working for the business reads them**:
  - Ask WURK;
  - website changes and page reviews;
  - posts;
  - the AI assistant that answers customers, and its suggested replies.
- How it works: the `Platform\Contracts\HouseRules` contract (Ai module: `HouseRulesBook`, table `assistant_rules`).

**Faster back office**

The Ask WURK panel now loads the first time it's opened, instead of on every screen. The back office's first load is
219.9 KB (budget 225).
