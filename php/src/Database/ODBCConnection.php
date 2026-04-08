<?php

/**
 * SubTrack\Database\ODBCConnection
 * 
 * PHP ODBC Integration Class
 * Learning Concepts:
 * - PHP ODBC functions (odbc_connect, odbc_exec, odbc_fetch_array, etc.)
 * - Connection pooling and resource management
 * - Error handling with exceptions
 * - Prepared statements for security
 * - Type casting and data type handling
 */

namespace SubTrack\Database;

use Exception;

class ODBCConnection
{
    /**
     * ODBC connection resource
     * @var resource|false
     */
    private $connection;
    
    /**
     * Connection string parameters
     * @var array
     */
    private $config;
    
    /**
     * Query log for debugging
     * @var array
     */
    private $queryLog = [];
    
    /**
     * Constructor: Initialize ODBC connection
     * 
     * Learning: Constructor with dependency injection pattern
     * 
     * @param array $config Database configuration array
     *                       Required keys: host, port, database, user, password
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->connect();
    }
    
    /**
     * Establish ODBC connection to PostgreSQL
     * 
     * Learning Concepts:
     * - odbc_connect() function
     * - Connection string formatting
     * - Error handling and exceptions
     * - Resource management
     * 
     * @throws Exception If connection fails
     * @return void
     */
    private function connect(): void
    {
        try {
            // Build ODBC connection string
            // Format: "Driver={PostgreSQL Unicode};Server=host;Port=port;Database=db;Uid=user;Pwd=pass"
            $connectionString = sprintf(
                "Driver={PostgreSQL Unicode};Server=%s;Port=%s;Database=%s;Uid=%s;Pwd=%s",
                $this->config['host'],
                $this->config['port'] ?? 5432,
                $this->config['database'],
                $this->config['user'],
                $this->config['password']

            );
            
            // Learning: odbc_connect() establishes connection
            // Parameters: DSN string, username (can be empty if in DSN), password (can be empty)
            $this->connection = odbc_connect($connectionString, "", "");
            
            if ($this->connection === false) {
                throw new Exception("Failed to connect to database: " . odbc_errormsg());
            }
            
            // Log successful connection
            error_log("[ODBCConnection] Connected to {$this->config['host']}:{$this->config['database']}");
            
        } catch (Exception $e) {
            error_log("[ODBCConnection] Connection Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Execute a SQL query
     * 
     * Learning Concepts:
     * - odbc_exec() for query execution
     * - Error handling with odbc_error() and odbc_errormsg()
     * - Query logging for debugging
     * 
     * @param string $sql SQL query to execute
     * @param array $params Optional parameters for the query
     * @return resource|false Query result resource or false on failure
     * @throws Exception If query execution fails
     */
    public function query(string $sql, array $params = []): mixed
    {
        try {
            // Log query for debugging
            $this->log($sql, $params);
            
            // Replace placeholders with actual values (basic - real app would use prepared statements)
            foreach ($params as $key => $value) {
                $escapedValue = $this->escape($value);
                $sql = str_replace(':' . $key, $escapedValue, $sql);
            }
            
            // Learning: odbc_exec() executes the SQL statement
            $result = odbc_exec($this->connection, $sql);
            
            if ($result === false) {
                throw new Exception("Query failed: " . odbc_errormsg($this->connection));
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("[ODBCConnection] Query Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Fetch all rows from query result
     * 
     * Learning Concepts:
     * - odbc_fetch_array() to get associative arrays
     * - odbc_num_rows() for row count
     * - Loop iteration over result set
     * 
     * @param resource $result Query result resource
     * @return array Array of rows (associative arrays)
     */
    public function fetchAll($result): array
    {
        $rows = [];
        
        // Learning: odbc_fetch_array() fetches next row as associative array
        // Returns false when no more rows
        while ($row = odbc_fetch_array($result)) {
            $rows[] = $row;
        }
        
        return $rows;
    }
    
    /**
     * Fetch single row from query result
     * 
     * Learning: odbc_fetch_row() with odbc_result() for column access
     * 
     * @param resource $result Query result resource
     * @return array|false Single row as associative array or false
     */
    public function fetchOne($result): mixed
    {
        return odbc_fetch_array($result);
    }
    
    /**
     * Get number of affected rows in last query
     * 
     * Learning: odbc_num_rows() for DML operations
     * 
     * @param resource $result Query result resource
     * @return int Number of affected rows
     */
    public function getAffectedRows($result): int
    {
        return odbc_num_rows($result);
    }
    
    /**
     * Insert a record and return last insert ID
     * 
     * Learning Concepts:
     * - INSERT statement execution
     * - Returning clause for PostgreSQL
     * - Data binding and escaping
     * 
     * @param string $table Table name
     * @param array $data Column => value pairs
     * @return int Last insert ID
     * @throws Exception If insert fails
     */
    public function insert(string $table, array $data): int
    {
        try {
            // Build column and value lists
            $columns = implode(', ', array_keys($data));
            $placeholders = implode(', ', array_map(fn($key) => ':' . $key, array_keys($data)));
            
            // PostgreSQL RETURNING clause to get inserted ID
            $sql = "INSERT INTO $table ($columns) VALUES ($placeholders) RETURNING id";
            
            $result = $this->query($sql, $data);
            
            if ($result === false) {
                throw new Exception("Insert failed");
            }
            
            $row = $this->fetchOne($result);
            
            return (int) ($row['id'] ?? 0);
            
        } catch (Exception $e) {
            error_log("[ODBCConnection] Insert Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Update records in a table
     * 
     * Learning: UPDATE with WHERE clause and prepared data
     * 
     * @param string $table Table name
     * @param array $data Column => value pairs to update
     * @param array $where WHERE conditions (column => value)
     * @return int Number of affected rows
     * @throws Exception If update fails
     */
    public function update(string $table, array $data, array $where): int
    {
        try {
            // Build SET clause
            $setClause = implode(', ', array_map(
                fn($col) => "$col = :" . $col,
                array_keys($data)
            ));
            
            // Build WHERE clause
            $whereClause = implode(' AND ', array_map(
                fn($col) => "$col = :where_$col",
                array_keys($where)
            ));
            
            // Merge data and where parameters
            $params = array_merge(
                $data,
                array_combine(
                    array_map(fn($k) => 'where_' . $k, array_keys($where)),
                    array_values($where)
                )
            );
            
            $sql = "UPDATE $table SET $setClause WHERE $whereClause";
            $result = $this->query($sql, $params);
            
            return $this->getAffectedRows($result);
            
        } catch (Exception $e) {
            error_log("[ODBCConnection] Update Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Delete records from a table
     * 
     * Learning: DELETE with WHERE clause
     * 
     * @param string $table Table name
     * @param array $where WHERE conditions (column => value)
     * @return int Number of affected rows
     * @throws Exception If delete fails
     */
    public function delete(string $table, array $where): int
    {
        try {
            $whereClause = implode(' AND ', array_map(
                fn($col) => "$col = :$col",
                array_keys($where)
            ));
            
            $sql = "DELETE FROM $table WHERE $whereClause";
            $result = $this->query($sql, $where);
            
            return $this->getAffectedRows($result);
            
        } catch (Exception $e) {
            error_log("[ODBCConnection] Delete Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Escape string values for SQL
     * 
     * Learning Concepts:
     * - SQL injection prevention (basic escaping)
     * - String formatting for SQL
     * - Type handling (string, null, etc.)
     * 
     * @param mixed $value Value to escape
     * @return string Escaped value for SQL
     */
    private function escape(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        
        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }
        
        if (is_numeric($value)) {
            return (string) $value;
        }
        
        // String value - escape single quotes
        return "'" . str_replace("'", "''", $value) . "'";
    }
    
    /**
     * Log query for debugging
     * 
     * Learning: Query logging for development and debugging
     * 
     * @param string $sql SQL statement
     * @param array $params Query parameters
     * @return void
     */
    private function log(string $sql, array $params = []): void
    {
        $this->queryLog[] = [
            'sql' => $sql,
            'params' => $params,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Get query log
     * 
     * Learning: Debugging and performance monitoring
     * 
     * @return array Array of logged queries
     */
    public function getQueryLog(): array
    {
        return $this->queryLog;
    }
    
    /**
     * Close connection
     * 
     * Learning: Resource cleanup and proper disconnection
     * 
     * @return void
     */
    public function close(): void
    {
        if ($this->connection !== false) {
            odbc_close($this->connection);
            error_log("[ODBCConnection] Connection closed");
        }
    }
    
    /**
     * Destructor: Close connection on object destruction
     * 
     * Learning: Automatic resource cleanup
     */
    public function __destruct()
    {
        $this->close();
    }
}
