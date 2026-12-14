<?php
require_once __DIR__ . '/app.php';

class DB
{
    private $connection;

    public function __construct()
    {
        // Leemos directamente desde $_ENV al instanciar la clase
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASSWORD'] ?? '';
        $db = $_ENV['DB_NAME'] ?? '';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $this->connection = new mysqli($host, $user, $pass, $db);
        } catch (mysqli_sql_exception $e) {
            error_log('Error de conexión a la base de datos: ' . $e->getMessage());
            http_response_code(500);
            die(json_encode(['status' => 'error', 'message' => 'No se pudo conectar con la base de datos.']));
        }

        $this->connection->set_charset("utf8mb4");
    }


    function bindQueryParams($statement, $sql_param_type, $param_array = array())
    {
        $param_value_reference[] = &$sql_param_type;
        for ($i = 0; $i < count($param_array); $i++) {
            $param_value_reference[] = &$param_array[$i];
        }

        call_user_func_array(array($statement, 'bind_param'), $param_value_reference);
    }

    function select($sql_query, $sql_param_type = "", $param_array = array())
    {
        if ($statement = $this->connection->prepare($sql_query)) {
            if (!empty($sql_param_type) && !empty($param_array)) {
                $this->bindQueryParams($statement, $sql_param_type, $param_array);
            }

            $statement->execute();
            $sql_query_result = $statement->get_result();

            $result_set = [];
            if ($sql_query_result && $sql_query_result->num_rows > 0) {
                while ($row = $sql_query_result->fetch_assoc()) {
                    $result_set[] = $row;
                }
            }

            if (!empty($result_set)) {
                return $result_set;
            }
        }
    }

    function insert($sql_query, $sql_param_type = "", $param_array = array())
    {
        if ($statement = $this->connection->prepare($sql_query)) {
            $this->bindQueryParams($statement, $sql_param_type, $param_array);
            $statement->execute();
            return $statement->affected_rows;
        }
    }

    function delete($sql_query, $sql_param_type = "", $param_array = array())
    {
        if ($statement = $this->connection->prepare($sql_query)) {
            if (!empty($sql_param_type) and !(empty($param_array))) {
                $this->bindQueryParams($statement, $sql_param_type, $param_array);
            }
            $statement->execute();
            return $statement->affected_rows;
        }
    }

    function execute($sql_query, $sql_param_type = "", $param_array = array())
    {
        if ($statement = $this->connection->prepare($sql_query)) {
            if (!empty($sql_param_type) && !empty($param_array)) {
                $this->bindQueryParams($statement, $sql_param_type, $param_array);
            }
            $statement->execute();
            $result = $statement->get_result();
            return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        } else {
            throw new Exception("Error preparing statement: " . $this->connection->error);
        }
    }

    function update($sql_query, $sql_param_type = "", $param_array = array())
    {
        if ($statement = $this->connection->prepare($sql_query)) {
            if (!empty($sql_param_type) and !(empty($param_array))) {
                $this->bindQueryParams($statement, $sql_param_type, $param_array);
            }
            $statement->execute();
            $statement->store_result();
            return $statement->affected_rows;
        }
        return 0;
    }
    public function beginTransaction()
    {
        $this->connection->begin_transaction();
    }

    public function commit()
    {
        $this->connection->commit();
    }

    public function rollback()
    {
        $this->connection->rollback();
    }

    public function getLastInsertId()
    {
        return $this->connection->insert_id;
    }
}
