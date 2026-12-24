/**
 * Commit messages follow Conventional Commits (https://www.conventionalcommits.org), i.e.
 * `feat: add device code grant` or `fix!: ...` for breaking changes.
 */
export default {
    extends: ['@commitlint/config-conventional'],
    rules: {
        // Bodies may contain long lines such as urls and code
        'body-max-line-length': [0],
        'footer-max-line-length': [0],
    },
};
