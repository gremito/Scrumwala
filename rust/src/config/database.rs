use laravel::config::database::{ConnectionConfig, Database};
use laravel::config::{self, Env};

#[config::section]
fn database(env: &Env) -> Database {
    let mut database = Database::from_env(env);

    database
        .add_connection(
            "mariadb",
            // `mariadb://` (not `mysql://`) makes the query builder emit MariaDB-compatible SQL.
            ConnectionConfig::new("mariadb://scrumwala:scrumwala@127.0.0.1/scrumwala_rust"),
        )
        .apply_env(env);

    database
}
