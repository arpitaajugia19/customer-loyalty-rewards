# Assumptions

The requirements leave several things open. These are the choices made and why.

| # | Gap | Assumption | Why |
|---|---|---|---|
| 1 | Who is the customer? | The end buyer of a box, with a web browser | The goal is customer loyalty |
| 2 | How is a purchase proved? | A unique code inside each box, ideally under a scratch label | No bill or shop system is needed, and the code is hidden until the box is opened |
| 3 | How is a customer identified? | 10-digit Indian mobile number and password | Simple and familiar; OTP was left out to avoid a paid SMS service |
| 4 | What does a code look like? | 12 random characters without 0, O, 1 and I | Hard to guess and easy to type |
| 5 | How are codes reused or stolen? | One use only; active only after the batch is dispatched; a batch can be blocked | Stops reuse and protects against codes taken from the factory |
| 6 | How is guessing stopped? | 5 wrong tries in 15 minutes pauses code entry | Allows typing mistakes but stops repeated guessing |
| 7 | How are codes printed? | The owner downloads a CSV once and gives it to the printer | Printing is outside this system; only hashes stay in the database |
| 8 | What is the reward model? | Points per box, set per product, exchanged for rewards with limited stock | Easy to understand and control |
| 9 | Who approves rewards? | The owner approves or rejects; rejecting returns points and stock | Gives a manual check before anything is handed out |
| 10 | Do points expire? | No | Keeps the first version simple |
| 11 | How is the reward delivered? | Handled by the owner outside the system | Delivery was not part of the requirements |
| 12 | How does someone become admin? | The role is changed directly in the database | No public way to create an admin, and no admin password in the repository |
| 13 | Scale and hosting | One factory, up to 500 codes per batch, running locally on XAMPP | Enough for a demonstration |
