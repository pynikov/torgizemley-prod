<?php
// Класс для работы с базой данных

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            $offset=(new DateTimeImmutable())->format('P');
            $this->connection->exec('SET SESSION time_zone='.$this->connection->quote($offset));
        } catch (PDOException $e) {
            throw $e;
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        if (PUBLIC_DEMO && !preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i',$sql)) throw new RuntimeException('Демонстрационная база доступна только для чтения');
        try {
            $stmt = $this->connection->prepare($sql);
            foreach ($params as $key=>$value) $stmt->bindValue(is_int($key)?$key+1:$key,$value,is_int($value)?PDO::PARAM_INT:($value===null?PDO::PARAM_NULL:PDO::PARAM_STR));
            $stmt->execute();
            return $stmt;
        } catch (PDOException $e) {
            throw $e;
        }
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return array_map([$this,'cleanRow'],$stmt->fetchAll());
    }
    
    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $row=$stmt->fetch(); return is_array($row)?$this->cleanRow($row):$row;
    }
    
    private function cleanRow(array $row):array {
        foreach(['content','full_content','short_content','description'] as $field)if(isset($row[$field])&&is_string($row[$field]))$row[$field]=safeHtml($row[$field]);
        return $row;
    }
    public function execute($sql, $params = []) {
        return $this->query($sql, $params);
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    public function exec($sql) {
        if(PUBLIC_DEMO)throw new RuntimeException('Запись отключена'); return $this->connection->exec($sql);
    }
    
    public function quote($string) {
        return $this->connection->quote($string);
    }
}
