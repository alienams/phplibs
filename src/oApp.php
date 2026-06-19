<?php 
namespace libams;

use \PDO; //wajib jika menggunakan PDO connection

class oApp {


	public function __construct($idapp='',$host='127.0.0.1',$udb='root',$pwddb='',$db='',$port='3306',$setmem='128M') 
	{
		$this->link = 0;
		$this->cSql = '';
		$this->host=$host;
		$this->port=$port;
		$this->userdb=$udb;
		$this->db=$db;
		$this->passdb=$pwddb;
		$this->idapp= isset($idapp) ? $idapp : '';
		$this->dsn='';
		$this->oData= [];
		$this->bulksql = [];
		$this->result_bulk_sql=[];
		$this->bulk_sql_error=[];

		set_exception_handler(function($e) {
    	 	http_response_code(200);
    		header('Content-Type: application/json');
    		echo json_encode(["status" => 0, "msg" => "Fatal error: " . $e->getMessage()]);
    		exit;
		});

		if ( ! file_exists('conf'))
		{
			mkdir("conf",0775,true);	
		}

		//if ( ! file_exists(dirname(__dir__,1)."/conf/config.inc.conf") )
		//{
		//	$fo = fopen(dirname(__dir__,1)."/conf/config.inc.conf","w");
		//	fclose($fo);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","host=localhost".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","db=".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","port=3306".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","userdb=".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","passdb=".PHP_EOL , FILE_APPEND | LOCK_EX);
		//}

		//Setup memory awal yang digunakan
		ini_set("memory_limit",$setmem);

		//Bentuk property koneksi  ke data base 
		$this->connect();
	}
	
	public  function test()
	{
		return phpversion()." Ready " ;
	}

	public  function connect()
	{
		try 
		{
			$this->dsn="mysql:dbname=".$this->db.";host=".$this->host.";charset=utf8";
			
			$this->link = new PDO($this->dsn,$this->userdb,$this->passdb,
			[
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,     // Aktifkan error mode exception
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC // Ambil data sebagai array asosiatif
			]);

		return true;

		}catch (PDOException $e) 
		{ 
			 return false;
		}
	}

	public function to_sql($nametable,$mode_operation,$array,$txtcriteria)
	{
		if ( $this->connect() ) 
		{
			$sql = "show columns from ".$nametable;
			$rq = $this->link->query($sql);
			$rcv = $array;
			$arraykeys = array_keys($array);
			$nkolom = count($rcv);

			switch($mode_operation)
			{
				case "ADD" :
				$cmm = "insert into ".$nametable."(";
				$val = "(";
				//while ($pointer_kolom = $rq->fetch_object()) //mysqli_fetch_object($rq)
				while ($pointer_kolom = $rq->fetch(PDO::FETCH_OBJ)) //mysqli_fetch_object($rq)
				{
					for ($look = 0; $look < $nkolom ;$look++)
					{
						if ( strtolower(trim($pointer_kolom->Field)) == strtolower(trim($arraykeys[$look])) )
						{
							$cmm .= $pointer_kolom->Field.",";
							$val .=  "'".$rcv[$arraykeys[$look]]."',";
						} 
					} 

				}
				$cmm = substr($cmm,0,strlen($cmm)-1).")values";
				$val = substr($val,0,strlen($val)-1).")";
				$cmm .= $val ;
				break ;

				

				case "UPDATE":
				$cmm = "update ".$nametable." set ";
				while ($pointer_kolom = $rq->fetch(PDO::FETCH_OBJ)) //mysqli_fetch_object($rq)
				{
					for ($look = 0; $look < $nkolom ;$look++)
					{
						if ( strtolower(trim($pointer_kolom->Field)) == strtolower(trim($arraykeys[$look])) )
						{
							$cmm .=  $pointer_kolom->Field."="."'".$rcv[$arraykeys[$look]]."',";
						} 
					}
				}
				$cmm = substr($cmm,0,strlen($cmm)-1)." where ".$txtcriteria;
				break;

				
				case "DELETE":
				$cmm = "delete from  ".$nametable." where ".$txtcriteria;
				break;
				
			
				case "OPT":
				$cmm = "";
				while ($pointer_kolom = $rq->fetch(PDO::FETCH_OBJ)) //mysqli_fetch_object($rq)
				{
					for ($look = 0; $look < $nkolom ;$look++)
					{
						if ( $pointer_kolom->Field == $arraykeys[$look])
						{
						$cmm .=  $pointer_kolom->Field."="."'".$rcv[$arraykeys[$look]]."',";
						}
					}
				}
				$cmm = substr($cmm,0,strlen($cmm)-1);
				break;

				default :
				$cmm = "select 'error sql command' as pesan";
				break;
			}
			return $cmm; #Result query
		}else
		{
			return "Koneksi ke server gagal";
		}

	} #end to_sql 

	public function build_sql_bulk()
	{
		return $this->exec_bulk_sql = implode(";\n",$this->bulksql);
	}


	public  function ptable_to_array($sql)
	{
		if ( $this->connect() )
		{
			$response = array();
			if ( $rest = $this->link->query($sql) )
			{
				while ( $brs =  $rest->fetch(PDO::FETCH_ASSOC) )
				{
					array_push($response,$brs);
				}
			} 
			return 	 $response;
		}else
		{
			return "Gagale konek ke servers";
		}
	} #end of myobj_table_to_array


	public function ptable_to_json($sql)
	{
	if ( $this->connect() )
	{
		$response = array();
		if ( $rest = $this->link->query($sql) )
		{
			while ( $brs =  $rest->fetch(PDO::FETCH_ASSOC) )
			{
				array_push($response,$brs);
			}
		} 
		return $response;
	}else
	{
		return "Gagale konek ke servers";
	}


	} #End of myobj_table_to_json

	public function ptable_to_object($sql)
	{
		if ( $this->connect() )
		{
			$response=[];
			$nloop = 0;
			if ( $rest = $this->link->query($sql) )
			{
				while ( $brs =  $rest->fetch(PDO::FETCH_OBJ) )
				{
					$response[$nloop] =  $brs;	 
					$nloop ++;
				}
			} 
			return 	 $response;
		}else
		{
			return "Gagale konek ke servers";
		}
	} #end of myobj_table_to_object

	public  function execute_sql($cSql)
	{
		$sresult = [];
		try 
		{
			$this->connect();
			$this->link->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$stmt = $this->link->prepare($cSql);
			$stmt->execute();
			$sresult=array("status"=>1,"msg"=>"Success","sql"=>$cSql);
		}
		catch (PDOException $e)
		{
			$sresult=array("status"=>0);
		}
		catch (Exception $e)
		{
			$sresult=array("status"=>0);
		}
		return  $sresult;
	} #end of execute_sql


	public function ptable_to_xml($oData)
	{
	  
	  $nomor=1;
	  
	  $xml = new \SimpleXMLElement('<table/>');
	  forEach($oData as $key=>$val)
		{
			$row = $xml->addChild("row");  
			$keys = array_keys((array)$val);
			forEach($keys as $x=>$y)
			{
				$xk=$keys[$x];
				//Mencegah adanya karakter khusu yang membuat error generate XML
				$xl=htmlspecialchars($val->$xk, ENT_XML1 | ENT_QUOTES, 'UTF-8'); 
				$row->addChild("$xk",$xl ); 
				$row->addChild("rowid", $nomor); 
			}
			 $nomor ++;
		}
		return $xml->asXML();
	}
	
	public function xml_to_array($oXml)
	{
		$xml = simplexml_load_string($oXml);
		$json = json_encode($xml);
		$array = json_decode($json,TRUE);
		return $array ;
		
	}
	
	public function xml_to2_array($oXml)
	{
		$xml = new SimpleXMLElement($oXml,LIBXML_NOCDATA);
		return (array)$xml;
		
	}
	
	public function remove_special_char($cVars)
    {
		$creturn = trim(str_replace(array('&'),' dan ',$cVars));
    	return trim(str_replace(array('/','#','$','&','@','!','/','<','>','%'),' ',$creturn));
    }
	
	public function date_to_mysqlformat($xdate)
	{
		return date("Y-m-d",strtotime($xdate));
	}

	public function get_id_trx($iddoc='DOC',$kcabang='',$userid='WEB',$nlencounter=1)
	{
		if ( $this->connect() )
		{
			$sqlid = "select get_document_id('$iddoc','$kcabang','$userid',$nlencounter) as iddocument";
			$ids = $this->ptable_to_object($sqlid) ;
			return $ids[0]->iddocument;
			
		}else
		{
			$resp = array("id"=>"","msg"=>"Gagal konek keserver","status"=>"0");
			return json_encode($resp);
		}
	}

	public function reset_trx_id($id='')
	{
		$sql = "delete from counterid where getid='$id'";
		if ( $this->connect() )
		{
			$this->link->query($sql );
		}
	}


	public function arrayToXml(array $data, string $root = 'root', string $itemName = 'item'): string
    {
        $xml = new \SimpleXMLElement("<?xml version=\"1.0\" encoding=\"UTF-8\"?><$root/>");
		
		if (!empty($data) && !is_array(reset($data))) {
			$data = [$data]; // Paksa bungkus menjadi array 2 dimensi
		}

        $this->buildXml($data, $xml, $itemName);

        return trim($xml->asXML());
    }

    private function buildXml($data, &$xml, $itemName)
    {
        foreach ($data as $key => $value) {

            // handle numeric index
            if (is_numeric($key)) {
                $key = $itemName;
            }

            // sanitize tag
            $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', $key);

            if (is_array($value)) {

                $subnode = $xml->addChild($key);
                $this->buildXml($value, $subnode, $itemName);

            } else {

                // handle boolean
                if (is_bool($value)) {
                    $value = $value ? 'true' : 'false';
                }

                // handle null
                if (is_null($value)) {
                    $value = '';
                }

                $xml->addChild($key, htmlspecialchars((string)$value));
            }
        }
    }
	public function addBulksql($sql)
	{
		$this->bulksql[] = ["sql"=>$sql,"status"=>"","error"=>"","roweffec"=>0];
	}
	public function addBulk_error_sql($sql)
	{
		$this->bulk_sql_error[] = $sql;
	}
	public function clearBulksql()
	{
		$this->bulksql=[];
	}
	public function addExecBulksql($sql=null)
	{
		$this->result_bulk_sql[]= $sql;
	}
	
	public function exec_bulk_sql($oBulk=null)
	{	
		// Jika $oBulk kosong/null, otomatis pakai $this->bulksql
		$oBulk = $oBulk ?? $this->bulksql;
		$this->bulk_sql_error=[];
		
		$lSuccess = true;
		if ( is_array($oBulk) )
		{
			if (  $this->connect() )
			{
				try{
					
					$this->link->beginTransaction();
					forEach($oBulk as $idx=>&$sql)
					{
						$result = $this->link->exec($sql["sql"]);
						if ( $result === false ) 
						{
							$errorDetails = $this->link->errorInfo();
							$sql["error"]="Terjadi kesalahan ".$errorDetails[2];
							$lSuccess = false;
							$this->addExecBulksql($sql);
							break;
							
						}else						
						{
							$sql["status"]="Success";
							$sql["roweffec"] = $result;
							$this->addExecBulksql($sql);
						}
						
					}
					
					if ( $lSuccess ) 
					{
						$this->link->commit();
					}else
					{
						if ($this->link->inTransaction())
						{
							$this->link->rollback();
						}
					}
				}catch (\Exception $e) 
				{ 
					$lSuccess = false;
					if (isset($sql)) {
						$sql["error"] = $e->getMessage();
						$this->addBulk_error_sql($sql);
					}
					if ($this->link->inTransaction()) {
						$this->link->rollback();
					}
				}
			}else
			{
				$lSuccess = false;
			}
			 
		}else
		{
			$lSuccess = false;
		}
		 
		
		$this->clearBulksql();
		
		return $lSuccess ;
	}
	
	
	
	public function load_table_schema($tb='')
	{
		if ( $this->connect() )
		{
			$sql = "select column_name,data_type,character_maximum_length,numeric_precision,numeric_scale,column_key
			FROM INFORMATION_SCHEMA.COLUMNS WHERE  TABLE_NAME ='$tb' AND TABLE_SCHEMA = DATABASE()
			"; 
			
			$oTbles = $this->ptable_to_array($sql);
			
			$xml = new \SimpleXMLElement("<?xml version=\"1.0\" encoding=\"UTF-8\"?><table/>");
			forEach($oTbles as $keys=>$vals)
			{
				$tdcols = $xml->addChild('row');
				$tdcols->addChild('fields', htmlspecialchars($vals["column_name"] ?? ''));
				$tdcols->addChild('type', htmlspecialchars($vals["data_type"] ?? ''));
				$tdcols->addChild('nwidth', htmlspecialchars((string)($vals["character_maximum_length"] ?? 0)));
				$tdcols->addChild('numscale', htmlspecialchars((string)($vals["numeric_precision"] ?? 0)));
				$tdcols->addChild('decimals', htmlspecialchars((string)($vals["numeric_scale"] ?? 0)));
				
			}
	 
			return trim($xml->asXML());
		}else
		{
			return false ;
		}
		 
	}
	
	public function get_external_data($cUrl=null)
	{
		$oCurl = curl_init();
		curl_setopt($oCurl,CURLOPT_URL,$cUrl);
		curl_setopt($oCurl, CURLOPT_RETURNTRANSFER, true); 
		$response = curl_exec($oCurl);
		if (curl_errno($oCurl)) {
			$rsp["status"] = 0;
			$rsp["message"] = curl_error($oCurl);
			$rsp["data"]= [];

		}else
		{
			$rsp["status"] = 1;
			$rsp["messagege"] = "Success";
			$rsp["data"]= json_decode($response, true);
			
		}
		curl_close($oCurl);
		return $rsp;
	}
	 
	

} #ENd of Classs
