# Manual Test Plan

Environment: XAMPP on Windows, Chrome. Date: 12 December 2026.

| # | Test | Expected result | Result |
|---|---|---|---|
| 1 | Register with an email in the mobile field | Error for invalid mobile | Pass |
| 2 | Register and log in | Dashboard shows 0 points | Pass |
| 3 | Create a batch of codes | Batch shows as generated | Pass |
| 4 | Dispatch the batch | Status changes to dispatched | Pass |
| 5 | Redeem a valid code | Used count goes up and points are added | Pass |
| 6 | Enter a wrong code | "This code is not valid" | Pass |
| 7 | Enter a code from a batch that is not active | Attempt logged as inactive | Pass |
| 8 | Make 3 or more wrong tries | User listed as suspicious | Pass |
| 9 | Request a reward without enough points | "You do not have enough points" | Pass |
| 10 | Enter a used code again | "This code has already been used" | Not yet run |
| 11 | Enter a code after 5 wrong tries | Asked to wait 15 minutes | Not yet run |
| 12 | Request a reward, then reject it | Points and stock return | Not yet run |
| 13 | Request a reward, then approve it | Status shows approved | Not yet run |
| 14 | Register the same mobile twice | Already registered error | Not yet run |
| 15 | Open `admin.php` as a customer | "Admins only" | Not yet run |
| 16 | Open `.env` in the browser | Access denied | Not yet run |
