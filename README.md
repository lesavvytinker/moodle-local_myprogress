# My progress (block_myprogress)

A block that shows learners their own progress through the units of their qualification, in plain words, with what to do next. Part of the Evidence Reporter suite; it needs **Evidence Reporter 0.61.0** or later, which works the statuses out, so learners see the same picture staff do.

## Where it goes

- **On a course page:** a progress bar (units competent out of units in the course) and each unit with its status. Units that need resubmitting are called out at the top, and each unit not yet finished links to the next assessment to start, continue or resubmit. A button opens the learner's evidence summary.
- **On the Dashboard:** each of the learner's courses that deliver units, with a progress bar and how many units are to resubmit or being marked.

Staff see nothing (a short note while editing the course, so they know what it is).

## Statuses

| Status | Meaning |
|---|---|
| Resubmit | An assessment for the unit was marked not satisfactory, with feedback, and the learner can see it |
| No attempts left | An assessment for the unit wasn't passed and every attempt has been used |
| Not started | Nothing submitted for the unit yet |
| In progress | Some assessments done or started |
| Being marked | Submitted and waiting, or marked but the result isn't released to the learner yet |
| Not yet competent | The unit is rated not yet competent |
| Competent | The unit is rated competent (marked *Credit transfer* or *RPL granted* where that's how) |

Results the learner can't see yet (hidden in the gradebook, held until RA and LLN are recorded, or not released in marking workflow) always show as **Being marked**, never as a pass or fail.

## Install

Install Evidence Reporter first, then this block. Add it to the Dashboard (*Site administration → Appearance → Default Dashboard page*, so every learner gets it) and to course pages.

## Licence

GNU GPL v3 or later.
