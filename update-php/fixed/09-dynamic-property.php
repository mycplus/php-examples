<?php
class Customer
{
    public $name = 'Ada';
    public $city = '';
}
$customer = new Customer();
$customer->city = 'London';
echo $customer->city, "\n";
