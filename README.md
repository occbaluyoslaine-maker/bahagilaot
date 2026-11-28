
```
## My system: BahagiLaot: Fishing Crew Share Computation>

**Developer:** Laine Joy Baluyos(BSIT 3C)

### The problem in my own words
One of the problem I see in Bagong Tanaw commercial fishing boats is that their earnings is computed by hands or manually and sometimes mistakes can happen about the calculation it makes the crew members feel that what they receive is not enough or short. This system will fix there problem by automatically calculate and records there expenses and divide the money.System that computes each crew member's share transparently. Crew members will see the trips they joined, the computation and their own shares so that there is no doubt about the money calculation.

### Roles
| Role | What they can do |
| --- | --- |
|Boat owners |record trips and expenses and set the scheme|
|Crew members | see the trips they joined, the computation and
their own shares.
 |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| users | id, full_name, username, password_hash, role (owner or crew), created_at |
| trips | id, trip_date, catch_value, owner_id, description|
| expenses | id, trip_id, expense_type, amount, description |
| crew shares | id, trip_id, crew_id, role, share_parts, share_amount |

### Key feature
The system automatically calculates the total earnings from each fishing trip after deducting expenses. It divides the remaining money among the boat owner and crew based on the sharing scheme, and PHP checks the computation to prevent users from changing the results through React.
The system computes the money of each fishing trip in PHP:
1. Net = catch value minus the total expenses
2. Owner's amount = net x owner_percent / 100
3. Crew pool = net minus the owner's amount
4. One part = crew pool divided by the total share_parts of the crew (the captain has more parts)
5. Each crew member's share = his share_parts x the value of one part

### Rules (who can do what)
- Boat owner can add, view, edit, and delete fishing trips and their expenses.
- Boat owner can set the sharing scheme and manage crew shares.
- Crew members can view only the trips they joined, the computation, and their own shares.
- Only the boat owner can add, edit, or delete trips, expenses, and crew rows. A crew member gets 403.
- An owner can only use his own trips. Another trip gives 404.
- A crew member can view only the trips he joined, and only his own share. Another trip gives 403.
- owner_percent must be between 0 and 100, otherwise 422.
- An expense amount must be above 0, otherwise 422.
- Total expenses of a trip cannot be more than its catch value, otherwise 409.
- share_parts must be above 0, otherwise 422.
- A crew member can be added to the same trip only once, otherwise 409.
- Shares are computed by PHP (net x owner percent, then the rest divided by share_parts). React cannot send its own amounts.

### API files (api/)
| File | What it does |
| --- | --- |
| _db.php | Database connection, reads and sends JSON |
| _auth.php | Checks if the user is logged in and his role (401, 403) |
| _rules.php | One function for each rule and the share computation |
| login.php | Login with a hashed password (POST) |
| trip.php | Trips: GET, POST, PUT, DELETE |
| expenses.php | Expenses: GET, POST, PUT, DELETE |
| crew.php | Crew members of a trip: GET, POST, PUT, DELETE |
| shares.php | Computation of the shares: GET to view, POST to save |

### Demo logins (sample data only)
| Username | Password | Role |
| --- | --- | --- |
| owner1 | password123 | Boat owner |
| crew1, crew2, crew3 | password123 | Crew member |
```

