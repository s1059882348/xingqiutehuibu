<?php
/**
 * Created by PhpStorm.
 * User: Zeno
 * Date: 2017/8/21
 * Time: 18:16
 */

class AppointmentSoap extends Soap {


    /**
     * 登陆
     *
     * @return mixed
     */
    public static function login(){

        $soap = new \Soap('appointment_soap');
        $data = $soap->get(
            'login',
            [
                'zhlx' => 4,
                'zhm' => self::$config->zhm,
                'mm' => self::$config->mm
            ],
            true
        );

        return $data;
    }

    /**
     * 获取医院列表
     *
     * @return mixed
     */
    public static function getHospitalList(){

        $soap = new \Soap('appointment_soap');
        return $soap->get(
            'getHosinfo',
            [
                //'rcode' => \Phalcon\Di::getDefault()->get('session')->get('appointment_soap_login_state')['randomAuthCode']
            ]
        );
    }

    /**
     * 查询医院信息
     *
     * @param $hid
     * @param $area
     *
     * @return mixed
     */
    public static function getHospitalInfo($hid, $area = ''){
        $soap = new \Soap('appointment_soap');
        $params = [
            'yydm'  => $hid,
            'ssqx' => $area
        ];

        return $soap->get('getDepinfo', $params);
    }

    /**
     * 根据医院获取该医院科室
     *
     * @param string $hid
     * @param string $keyword
     * @return mixed
     */
    public static function getDepartList($hid, $keyword = ''){

        $soap = new \Soap('appointment_soap');
        $params = [
            'yydm'  => $hid,
            'ksmc' => $keyword
        ];

        return $soap->get('getDepinfo', $params);
    }


    public static function getProfessionalInfo($hid, $departId, $keyword = ''){
        $soap = new \Soap('appointment_soap');
        $params = [
            'yydm' => $hid,
            'ksdm' => $departId,
            'zkmc' => $keyword
        ];

        return $soap->get('getProfessinfo', $params);
    }

    public static function getDoctorList($hid, $departId, $doctorName = ''){
        $soap = new \Soap('appointment_soap');
        $params = [
            'yydm'  => $hid,
            'ksmc' => $departId,
            'ysxm' => $doctorName
        ];


        return $soap->get('getDocinfo', $params);
    }

    public static function getDoctorSchedule($hid, $doctorId, $date, $type = 0){
        $soap = new \Soap('appointment_soap');
        $params = [
            'yydm'  => $hid,
            'sdt' => $date,
            'docno' => $doctorId,
            'bb' => $type
        ];


        return $soap->get('getDoctorScheItem', $params);
    }

    public static function getDoctorScheduleList($hid, $start, $end, $depart, $profess, $doctorId = '', $doctorName = '', $class = 0, $type = 0, $stat = 0){
        $soap = new \Soap('appointment_soap');
        $params = [
            'yydm'  => $hid,
            'sdt' => $start,
            'edt' => $end,
            'deptno' => $depart,
            'profesno' => $profess,
            'docno' => $doctorId,
            'docnm' => $doctorName,
            'km' => $class,
            'bb' => $type,
            'sstat' => $stat
        ];


        return $soap->get('getDoctorSche', $params);
    }

    public static function createOrder(array $params){
       $soap = new \Soap('appointment_soap');
       $params = [
           'pbid' => $params['pbid'],
           'xm' => $params['xm'],
           'xb' => $params['xb'],
           'csrq' => $params['csrq'],
           'klx' => '',
           'kh' => '',
           'zjlx' => 1,
           'zjhm' => $params['zjhm'],
           'lxdh' => '',
           'sjhm' => $params['sjhm']
       ];

       return $soap->get('doBespOrderPerson', $params);
    }

    public static function cancelOrder($oid){
        $soap = new \Soap('appointment_soap');
        $params = [
            'ghdh' => $oid
        ];

        return $soap->get('doBespCancel', $params);
    }
}