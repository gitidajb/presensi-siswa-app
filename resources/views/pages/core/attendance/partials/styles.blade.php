<style>
        /* html { 
            background-image: url('{{ asset('assets/images/bg.webp') }}');
            background-size: cover !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
        } */
        /* .box-bg{
            background: rgba(0, 0, 0, 0.3); */
        /* } */
        @media (max-width: 576px) {
            .sm-text-white{ color: #fff;}
        }
        .dt-paging{
            display: none;
        }
        .box-preview .img{
            width: 100px;
            background-size: cover !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
        }
        table tr td{
            padding: 5px !important;
        }
        table tr th{
            padding: 5px !important;
            text-align: left !important;
        }
        input.barcode-background {
            background: repeating-linear-gradient(
                90deg, 
                rgba(0, 0, 0, 0.2), 
                rgba(0, 0, 0, 0.2) 3px, 
                rgba(255, 255, 255, 0.2) 3px, 
                rgba(255, 255, 255, 0.2) 6px  
            );
            border-radius: 0 !important;
            color: rgb(0, 0, 0); 
            /* color: rgba(255, 255, 255, 0.68);  */
            font-size: 26px !important;
            font-weight: bold !important;
            letter-spacing: 1px !important;
            text-align: center !important; 
            border: 5px solid #fff !important;
            padding: 15px;
        }
    </style>




    <style>
        video, canvas {
            width: 100%;
            height: 240px;
            border: 1px solid #ccc;
            border-radius: 6px;
            object-fit: cover;
        }
        .container {
            display: flex;
            gap: 10px;  
            align-items: center;
            margin-top: 10px;
        }
    </style>