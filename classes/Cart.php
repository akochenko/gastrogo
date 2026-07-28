<?php 

class Cart
{
    private $items = [];

    public function addItem(MenuItem $menuItem, $quantity) {
        $id = $menuItem->getId();
        if (!isset($this->items[$id])) {
            $this->items[$id] = [
                'id' => $id,
                'name' => $menuItem->getName(),
                'price' => $menuItem->getPrice(),
                'quantity' => $quantity,
                'restaurant_id' => $menuItem->getRestaurantId(),
                'image_path' => $menuItem->getImagePath() 
            ];
        } else {
            $this->items[$id]['quantity'] += $quantity;
        }
    }
    
    //this method removes an item from the cart
    //preconditions: there's one or more items in the cart with this item ID
    //postconditions: all items with this item ID are removed from the cart
    public function removeItem($itemId)
    {
        unset($this->items[$itemId]);
    }

    //this method changes the quantity of an item in the cart
    //preconditions: there's one or more items in the cart with this item ID
    //postconditions: the quantity of the item with this item ID is changed to what the user sets
    public function updateItemQuantity($itemId, $quantity)
    {
        if (isset($this->items[$itemId])) {
            $this->items[$itemId]['quantity'] = $quantity;
        }
    }

    //accessor methods
    public function getItems()
    {
        return $this->items;
    }

    public function getTotalItems()
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item['quantity'];
        }
        return $total;
    }

    public function getTotal()
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        return $total;
    }

    //this method clears the cart 
    //preconditions: the session is over (order was placed or user exited the restaurant)
    //postconditions: the cart is empty
    public function clearCart()
    {
        $this->items = [];
    }
}
