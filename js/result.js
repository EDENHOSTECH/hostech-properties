const toast = document.querySelector('#toast');
const toastIcon = document.querySelector('#toastIcon');
const toastTitle = document.querySelector('#toastTitle');
const toastMessage = document.querySelector('#toastMessage');
const toastClose = document.querySelector('#toastClose');

let toastTimer;

function showToast(title, message, type = "success"){
    clearTimeout(toastTimer);
    if(type === 'success'){
        toast.classList.remove('error');
        toastIcon.classList.remove('fa-exclamation-circle');
        
        toast.classList.add('success');
        toastIcon.classList.add('fa-check-circle');
    }
    else{
        toast.classList.remove('success');
        toastIcon.classList.remove('fa-check-circle');
        
        toast.classList.add('error');
        toastIcon.classList.add('fa-exclamation-circle');
        
    }

    toastTitle.textContent = title;
    toastMessage.textContent = message;

    toast.hidden = false;

    toastTimer = setTimeout(function(){
        toast.hidden = true;
    }, 3000);
}

// FETCH Properties
const propertyResults = document.querySelector('#propertyResults');
const message = document.querySelector('#message');
// Select the edit form fields
const editId = document.querySelector('#editId');
const editTitle = document.querySelector('#editTitle');
const editPrice = document.querySelector('#editPrice');
const editLocation = document.querySelector('#editLocation');
const currentPropertyImage = document.querySelector('#currentPropertyImage');
const editImage = document.querySelector('#editImage');
const editDescription = document.querySelector('#editDescription');

fetch("execute/get-properties.php")
.then(function(response){
    if(!response.ok){
        throw new Error("HTTP Status: " + response.status);
    }

    return response.json();
}).then(function (data){
    console.log("Properties response:", data);

    if(!data.success){
        message.textContent = "Unable to load properties.";
        propertyResults.textContent = data.message || "Something went wrong. Please try again.";
        
        return;
    }
    console.log("Total Properties: " + data.properties.length);

    propertyResults.replaceChildren();

    // Display the result check
    const total = data.properties.length;
    message.textContent = `${total} ${total === 1 ? 'property' : 'properties'} found`;

    // No result at all
    if(data.properties.length === 0){
        propertyResults.textContent = "No properties available at the moment, check back later.";
        return;
    }
    
    

    data.properties.forEach(function(property){

        const card = document.createElement('div');
        card.classList.add("card");

        const image = document.createElement('img');
        image.src = "uploads/" + property.image;
        image.alt = property.title;

        const details = document.createElement('div');
        details.classList.add('details');

        const title = document.createElement('p');
        title.classList.add('title', 'property-title');
        title.textContent = property.title;

        const locationIcon = document.createElement('i');
        locationIcon.classList.add('fas', 'fa-map-marker-alt');

        const location = document.createElement('p');
        location.classList.add('location');
        location.append(locationIcon, " " + property.location + ", Lagos");
        

        const description = document.createElement('p');
        description.classList.add('property-description');
        description.textContent = property.description;

        const price = document.createElement('p');
        price.classList.add('price');

        const formattedPrice = Number(property.price).toLocaleString('en-NG', {
            style: "currency",
            currency: "NGN",
            maximumFractionDigits: 0
        });
        price.textContent = formattedPrice;

        const allButton = document.createElement('div');
        allButton.classList.add('options');


        const viewButton = document.createElement('button');

        viewButton.type = "button";
        viewButton.classList.add('button', 'space');
        viewButton.textContent = 'View';
        viewButton.disabled = true;

        const editButton = document.createElement('button');

        editButton.type = "button";
        editButton.classList.add('button', 'edit-button');
        editButton.textContent = 'Edit';

        editButton.addEventListener('click', function(){
            editId.value = property.id;
            editTitle.value = property.title;
            editLocation.value = property.location;
            editPrice.value = property.price;
            editDescription.value = property.description;
            currentPropertyImage.src = "uploads/" + property.image;
            editImage.value = "";

            openEditModal();
        });

        const deleteButton = document.createElement('button');

        deleteButton.type = "button";
        deleteButton.classList.add('button', 'delete-button');
        deleteButton.textContent = 'Delete';

        deleteButton.addEventListener('click', function(){
            // const confirmed = confirm("Are you sure you want to delete this property?");
            // if(!confirmed){
            //     return;
            // }
            deleteText.textContent = property.title + "\n Property ID: " + property.id;
            idInput.value = property.id;
            openDeleteModal();
        });


        allButton.append(viewButton, deleteButton, editButton);
        details.append(title, location, description, price, allButton);
        card.append(image, details);

        propertyResults.appendChild(card);

    });
}).catch(function(error){
    console.error("Unable to fetch properties: ", error);

    message.textContent = "Unable to load properties.";
    propertyResults.textContent = "Properties could not be loaded. Please refresh the page.";
});

// MODAL
const editModal = document.querySelector('#editModal');
const closeEditModal = document.querySelector('#closeEditModal');

function openEditModal(){
    editModal.classList.add('active');
}
function closeModal(){
    editModal.classList.remove('active');
}
closeEditModal.addEventListener('click', closeModal)

document.addEventListener('keydown', function(event){
    if(event.key === "Escape"){
        closeModal();
    }
});

// EDIT MODAL SUBMISSION CODE
const editPropertyForm = document.querySelector('#editPropertyForm');
console.log("Edit form found: ", editPropertyForm);


editPropertyForm.addEventListener('submit', function (event) {
   event.preventDefault();

   console.log("HOSTECH: Submit event detected");
   
   const formData = new FormData(editPropertyForm);

   fetch(
    "execute/update-property.php", {method: "post", body: formData}
   ).then(async function (response){

    const data = await response.json();

        if(!response.ok)
        {
            throw new Error(data.message || "HTTP Status " + response.status);
        }
        return data;
    }).then(function (data){
        if(!data.success){
            showToast('Error', data.message || "Unable to update property", 'error');
            return;
        }     
        showToast('Updated', 'Property Updated Successfully!', 'success');

        closeModal();
        setTimeout(function(){
            window.location.replace("result.html");
        }, 1500);


   }).catch(function(error){
        console.error("Unable to fetch properties: ", error);
        showToast('Error', error.message || "Unable to update property", 'error');
   });

});


const deleteModal = document.querySelector('#deleteModal');
const closeDeleteModal = document.querySelector('#closeDeleteModal');
const deletePropertyForm = document.querySelector('#deletePropertyForm');
const idInput = document.querySelector('#idInput');
const deleteProperty = document.querySelector('#deleteProperty');
const deleteText = document.querySelector('#deleteText');
const declineDelete = document.querySelector('#declineDelete');

closeDeleteModal.addEventListener('click', closeDeleteModalFunction);

let isDeleting = false;

deletePropertyForm.addEventListener('submit', function(event){
    event.preventDefault();

    let deletionSuccessed = false;

    if(isDeleting){
        return;
    }

    isDeleting = true;

    deleteProperty.disabled = true;
    deleteProperty.textContent = "Deleting.....";


    const formData = new FormData(deletePropertyForm);

    fetch('execute/delete-property.php', {method: "post", body: formData}).then(
        async function (response){
            const data = await response.json();

            if(!response.ok){
                throw new Error(data.message || 'HTTP Status: ' + response.status);
            }

            return data;
        }
    ).then(function (data){
        if(!data.success){
            showToast('Error', data.message || "Unable to delete property", 'error');
            return;
        }

        // Confirm record is deleted
        deletionSucceded = true;

        showToast('Successful', 'Property Deleted Successful', 'success');

        setTimeout(
            function (){
                window.location.replace('result.html');
            }, 1500
        );
    }).catch(function (error){
        console.error("Unable to delete property:", error);

        showToast("Error", error.message || "Unable to delete property", 'error');
    }).finally(function(){
        if(!deletionSucceded){
            isDeleting = false;
            deleteProperty.disabled = false;
            deleteProperty.textContent = 'Yes, Delete Property';
        }
    });
});
function openDeleteModal(){
    deleteModal.classList.add('active');
}
function closeDeleteModalFunction(){

    if(isDeleting){return;}

    deleteModal.classList.remove('active');
    idInput.value = "";
}
declineDelete.addEventListener('click', function(){
    closeDeleteModalFunction();
});

// Delete Property
// function deleteProperty(propertyId){

//     const formData = new FormData();

//     formData.append('id', propertyId);

//     console.log("Property ID to delete:", propertyId);

//     fetch('execute/delete-property.php', {method: "post", body: formData}).then(
//         async function (response){
//             const data = await response.json();

//             if(!response.ok){
//                 throw new Error(data.message || "HTTP Request:" + response.status);
//             }
            
//             return data;
//         }
//     ).then(function (data){
//         if(!data.success){
//             console.log('Unable to delete property', data.message);
//             showToast("Error", data.message || "Unable to delete property", "error");
//             return;
//         }
//         showToast('Success', 'Property Deleted Successfully', 'success');
//         setTimeout(
//             function(){
//                 window.location.replace('result.html');
//             }, 1500
//         );

//     }).catch(function (error){
//         console.log('Unable to delete property', error.message);
//         showToast('Error', error.message, 'error');
//     });

// }
