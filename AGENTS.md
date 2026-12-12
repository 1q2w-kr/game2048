# AGENTS.md - 2048 Game Development Guide

## Panchan Club

Read `docs/panchan/STANDARDS.md` and `docs/panchan/VERSION` in this checkout. With the workspace, also apply parent instructions and check the snapshot using `python3 ../panchan/tools/game.py sync-standards --check game2048`. Standalone work uses the committed snapshot.

Preserve the canonical address and member IDs. Use `FunAuth.fetch` for APIs and clear account UI on authentication changes. Run `php -l index.php`, `php -l api/game.php` and `node --check js/app.js`. List runtime assets in `web-assets.json`. Verify the staged files before running any manual deployment.


## Development Environment

### Local Setup

Run the PHP service from the full Fun workspace with a local database. See `docs/panchan.md` at the workspace root for isolated tests.

## Service Status Guard
- `index.php` and `api/game.php` must call `fun_service_require_enabled('game2048')` from `fun/common/service/guard.php` so `operating`/`construction`/`blocked` states apply.

### Database

The API initializes missing tables from `dbinit/0001_init.sql`. Validate 36-character UUIDs and store the compact 32 hex digits for compatibility. Reject duplicates in either representation.

## Code Patterns

### PHP API Response Pattern
```php
// Success
function jsonSuccess($data) {
    echo json_encode(array_merge(['ok' => true], $data), JSON_UNESCAPED_UNICODE);
    exit;
}

// Error
function jsonError($error, $message, $code = 400) {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $error, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}
```

### JavaScript Fetch Pattern
```javascript
async function callAPI(action, data = null) {
    const url = '/fun/game2048/api/game.php' + (data ? '' : `?action=${action}`);
    const options = {
        method: data ? 'POST' : 'GET',
        credentials: 'same-origin',
    };

    if (data) {
        options.headers = { 'Content-Type': 'application/json' };
        options.body = JSON.stringify({ action, ...data });
    }

    const response = await window.FunAuth.fetch(url, options);
    return response.json();
}
```

### Board Rendering Pattern
```javascript
render() {
    this.boardEl.innerHTML = '';

    for (let r = 0; r < 4; r++) {
        for (let c = 0; c < 4; c++) {
            const value = this.game.board[r][c];
            const tile = document.createElement('div');
            tile.className = 'game2048__tile';

            if (value > 0) {
                tile.classList.add('game2048__tile--filled');
                tile.setAttribute('data-value', value);
                tile.textContent = value;
            }

            this.boardEl.appendChild(tile);
        }
    }
}
```

## Testing Workflow

### Manual Testing Steps

1. **Guest Play**
   - Open game without logging in
   - Play until win/lose
   - Verify no leaderboard submission option

2. **Logged-in Play**
   - Log in to Gnuboard7
   - Play until win
   - Verify submit button appears
   - Submit score
   - Check leaderboard for entry
   - Check personal history

3. **Input Testing**
   - Keyboard: Press all arrow keys
   - Touch: Swipe in all 4 directions on mobile
   - Buttons: Click all 4 direction buttons

4. **Edge Cases**
   - Win on exact 50 moves
   - Try to submit duplicate session token (should fail)
   - Submit invalid board state (no 2048 tile - should fail)

### Debugging Tips

**Check Browser Console**:
```javascript
// View auth state
console.log(window.__FUN_AUTH_STATE__);

// View game board
console.log(gameUI.game.board);

// Check timer
console.log(gameUI.timer.elapsed);
```

**Check PHP Errors**:
```bash
# In api/game.php, temporarily enable:
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

**Check Database**:
```sql
-- View recent scores
SELECT * FROM game2048_scores ORDER BY created_at DESC LIMIT 10;

-- Check for duplicates
SELECT session_token, COUNT(*) FROM game2048_scores GROUP BY session_token HAVING COUNT(*) > 1;

-- View leaderboard
SELECT member_srl, completion_time_total_ms, move_count
FROM game2048_scores
WHERE member_srl IS NOT NULL
ORDER BY completion_time_total_ms ASC, move_count ASC
LIMIT 10;
```

## Common Issues

### Issue: "Database connection failed"
**Cause**: `fun/common/db.php` not found or database credentials wrong

**Solution**:
```bash
# Check db.php exists
ls -la fun/common/db.php

# Verify local DB environment settings without displaying secret values.
```

### Issue: "Session token not unique"
**Cause**: Browser cache or duplicate submission

**Solution**:
```javascript
// Force new session token
this.game.sessionToken = crypto.randomUUID();
```

### Issue: Board rendering blank
**Cause**: JavaScript error or DOM not ready

**Solution**:
```javascript
// Check DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
```

### Issue: Touch gestures not working
**Cause**: Missing `passive: true` on touch events

**Solution**:
```javascript
element.addEventListener('touchstart', handler, { passive: true });
```

## Performance Optimization

### Database Indexes
Ensure these indexes exist for optimal query performance:
```sql
-- Check indexes
SHOW INDEX FROM game2048_scores;

-- Should have:
-- idx_ranking (completion_time_total_ms, move_count)
-- idx_member_history (member_srl, created_at DESC)
-- uq_session_token (session_token)
```

### Frontend Optimization
- Board rendering is O(n²) for 4x4 grid - acceptable
- Timer updates every 10ms - minimal CPU usage
- No tile animations - reduces layout thrashing
- Use `requestAnimationFrame` if adding animations

## Deployment Checklist

Before deploying changes:

- [ ] Test against a local disposable database
- [ ] Verify guest play works
- [ ] Verify logged-in play works
- [ ] Check leaderboard loads
- [ ] Check personal history loads
- [ ] Test swipe controls, page zoom and small screen layout
- [ ] Verify dark mode
- [ ] Run database migration if schema changed
- [ ] Update version in `config/service.php`
- [ ] Commit changes to git

## Git Workflow

Commit and push inside the game repository, then update the workspace submodule pointer. Deployment is a separate manual workflow. Review the PHP server logs for errors without printing tokens or identity data.

## Code Style Guidelines

- **PHP**: Follow PSR-12 (but this is a simple service, so not strict)
- **JavaScript**: Use ES6+ features (classes, arrow functions, destructuring)
- **CSS**: Use BEM-like naming (`game2048__element--modifier`)
- **Comments**: Add comments for complex logic (e.g., tile merge algorithm)

## Security Checklist

- [ ] All user input sanitized (prepared statements)
- [ ] CSRF protection on API (origin check)
- [ ] Session token uniqueness enforced (DB constraint)
- [ ] Board validation on server (not client)
- [ ] Time/move sanity checks
- [ ] No SQL injection vectors
- [ ] No XSS vectors (HTML escaped in leaderboard nicknames)

## Resources

- **Gnuboard7 Docs**: see the upstream `g7/README.md` and `g7/INSTALL.md`
- **2048 Original**: https://github.com/gabrielecirulli/2048 (reference for game logic)
- **Fun Common Patterns**: See `/fun/common/AGENTS.md`
- **Database Schema**: See `dbinit/0001_init.sql`
