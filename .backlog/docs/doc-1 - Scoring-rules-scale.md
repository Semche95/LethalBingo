---
id: doc-1
title: Scoring rules scale
type: specification
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:15:00Z'
---
# Scoring rules scale

Each rule of a game's round earns **value × coefficient** points; the game score is the sum of the points of its rules. The coefficient can be negative (penalty).

## Value of a computed rule

Computed from the validated squares of the game:

- **Validated squares**: number of validated squares.
- **Lines of 4 validated squares** and **Lines of 5 validated squares**: among the 16 lines of the grid (5 rows, 5 columns, 2 diagonals of 5 squares, 4 diagonals of 4 squares: A2-D5, B1-E4, A4-D1, B5-E2). A line of 4 is made of 4 contiguous validated squares (positions 1 to 4 or 2 to 5, or a whole 4-square diagonal). A complete line only counts as a line of 5, never also as a line of 4.

## Value of a free rule

Entered by the referee in the Points modal of the game page, once the game is stopped; 0 until it is entered. Resetting the game clears the entered values, and removing a rule from a round clears its values in the games of that round.

## Calculation and display

Points are recalculated on every display: a modified coefficient also applies to games already played. The per-rule breakdown and the total are only shown to the referee (Points modal of the game page, docs/GAME.md section 4).
