<x-emails.layout title="Mavira Health order confirmation">
    <p>Hi {{ $firstName }} {{ $lastName }},</p>
    <p>Your order has been received and a tax invoice will be mailed to you shortly.</p>
    <table cellpadding="6" cellspacing="0" class="orderdetail" style="background-color: #0B52CC;border: 1px solid #0A2F70;border-radius: 6px 6px 6px 6px;color: #FFFFFF;width: 100%;">
        <thead style="background: none repeat scroll 0 0 #0A2F70;border: 0 none;">
            <tr>
                <th colspan="2" style="height:40px;font-size: 18px;" height="40" align="left">Order Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="border-bottom:1px solid #fff;height:30px;" height="30">Order Number</td>
                <td style="border-bottom:1px solid #fff;height:30px;" height="30" align="right">{{ $orderId }}</td>
            </tr>
            <tr>
                <td style="border-bottom:1px solid #fff;height:30px;" height="30">Mavira Health Form Builder Activation</td>
                <td style="border-bottom:1px solid #fff;height:30px;" height="30" align="right">${{ $amount }} AUD </td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td style="height:30px;" height="30"><b>Total</b></td>
                <td style="height:30px;" height="30" align="right"><b>${{ $amount }} AUD </b></td>
            </tr>
        </tfoot>
    </table>
    <p>If you have any questions or require assistance you can contact us at anytime at support@scanlink.net.au or call us during business hours on Monday to Friday on 0417557640.</p>
    <br/>
    <p>Sincerely,</p>
    <p>Customer Support Team</p>
</x-emails.layout>
