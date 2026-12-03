<?php

namespace App\Helpers;

/**
 * Trait ResponderHelper
 *
 * @package App\Helpers
 */
trait ResponderHelper
{
    /**
     * Default response application
     *
     * @param bool $status
     * @param int $code
     * @param string $message
     * @param null $data
     * @return \Illuminate\Http\JsonResponse
     */
    protected function response(bool $status, int $code, string $message, $data = null, $other = [])
    {
        return response()
            ->json(
                collect(
                    [
                        'status' => $status,
                        'message' => $message,
                        'data' => $data
                    ]
                )->merge($other),
                $code
            );
    }

    protected function responsePaginate($data = null, int $code = 200, string $message = 'Success', $other = [])
    {
        $content = [
            'data'  => $data,
            'current_page' => $data->currentPage(),
            'first_item' => $data->firstItem(),
            'last_item' => $data->lastItem(),
            "per_page" => $data->perPage(),
            'last_page' => $data->lastPage(),
            "total" => $data->total(),
        ];

        return response()
            ->json(
                collect(
                    [
                        'status' => true,
                        'message' => $message,
                        'data' => $content
                    ]
                )->merge($other),
                $code
            );
    }

    /**
     * Response Success
     *
     * @param String $message Message
     * @param String $data    Data
     *
     * @return json
     */
    public function responseSuccess($code = 200 , $message = 'Success', $data = null, $other = [])
    {
        return $this->response(true, $code, $message, $data, $other);
    }

    /**
     * Response Failed
     *
     * @param String $message Message
     * @param Int    $code    Code
     * @param String $data    Data
     *
     * @return json
     */
    public function responseFailed($message, $code, $data = null)
    {
        $result = $this->messageResponseFailed($message, $code);
        $code = $result['code'];
        $msg = $result['message'];

        return $this->response(false, $code, $msg, $data);
    }

    /**
     * Get Message Response Failed
     *
     * @param String $message Message
     * @param Int $code    Code
     *
     * @return json
     */
    // public function messageResponseFailed($message, $code = 500)
    // {
    //     $code = $code <= 0 && gettype($code) == 'integer' ? 500 : $code;
    //     $msg = $message == "" ? 'Something went wrong' : $message;
    //     $data = null;

    //     if (gettype(json_decode($message)) == 'object') {
    //         $objectMsg = json_decode($message);
    //         if (isset($objectMsg->message)) {
    //             $msg = $objectMsg->message ? $objectMsg->message : 'Something went wrong';
    //             if (property_exists($objectMsg, 'code')) {
    //                 $code = $objectMsg->code > 0 ? $objectMsg->code : $code;
    //             }
    //             if (property_exists($objectMsg, 'data')) {
    //                 $data = gettype($objectMsg->data) == 'object' ? $objectMsg->data : $data;
    //             }
    //         } else if (isset($objectMsg->errors)) {
    //             if (gettype($objectMsg->errors) == 'array') {
    //                 if (gettype(collect($objectMsg->errors)->first()) != 'array') {
    //                     $msg = collect($objectMsg->errors)->first();
    //                 } else if (count(collect($objectMsg->errors)->first()) > 0) {
    //                     $msg = collect($objectMsg->errors)->first()[0];
    //                 }
    //             } else {
    //                 $msg = $objectMsg->errors ? $objectMsg->errors : 'Something went wrong';
    //             }
    //         } else {
    //             $msg = 'Something went wrong';
    //         }
    //     }

    //     return [
    //         'code' => $code,
    //         'message' => $msg,
    //         'data' => $data
    //     ];
    // }





    public function messageResponseFailed($message, $code = 500)
    {
        // Memastikan kode adalah integer dan lebih besar dari 0
        $code = is_int($code) && $code > 0 ? $code : 500;

        // Pesan default jika tidak ada pesan yang diberikan
        $msg = empty($message) ? 'Something went wrong' : $message;

        $data = null;

        // Jika pesan berbentuk JSON, lakukan decoding
        if (is_string($message) && json_decode($message) !== null) {
            $objectMsg = json_decode($message);

            if (isset($objectMsg->message)) {
                $msg = !empty($objectMsg->message) ? $objectMsg->message : 'Something went wrong';

                if (property_exists($objectMsg, 'code')) {
                    $code = is_int($objectMsg->code) && $objectMsg->code > 0 ? $objectMsg->code : $code;
                }

                if (property_exists($objectMsg, 'data')) {
                    $data = is_object($objectMsg->data) ? $objectMsg->data : $data;
                }
            } elseif (isset($objectMsg->errors)) {
                if (is_array($objectMsg->errors)) {
                    $firstError = collect($objectMsg->errors)->first();

                    if (is_array($firstError) && count($firstError) > 0) {
                        $msg = $firstError[0];
                    } elseif (!is_array($firstError)) {
                        $msg = $firstError;
                    }
                } else {
                    $msg = !empty($objectMsg->errors) ? $objectMsg->errors : 'Something went wrong';
                }
            } else {
                $msg = 'Something went wrong';
            }
        }

        return [
            'code' => $code,
            'message' => $msg,
            'data' => $data,
        ];
    }
}