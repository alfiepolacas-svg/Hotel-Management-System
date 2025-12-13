# Test Suite

This directory contains all test files for the Hotel Management System.

## Structure

```
tests/
├── ui/                     # UI and frontend tests
│   ├── test-buttons.html   # Button hover state testing
│   └── debug_layout.html   # Sidebar layout debugging
│
├── database/               # Database tests
│   └── test_columns.php    # Column structure validation
│
└── unit/                   # Unit tests (future)
```

## Running Tests

### UI Tests
1. **Button Test**: Open `/tests/ui/test-buttons.html` in your browser
2. **Layout Debug**: Open `/tests/ui/debug_layout.html` to test sidebar overlaps

### Database Tests
1. **Column Test**: Run `php tests/database/test_columns.php` from command line

## Security Note
⚠️ Test files should not be deployed to production. Add `/tests/` to your deployment exclusion list.

## Adding New Tests
- Place UI/visual tests in `/ui/`
- Place database tests in `/database/`
- Place PHP unit tests in `/unit/`