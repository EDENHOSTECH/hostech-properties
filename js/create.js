
const createForm = document.querySelector('#createForm');
const createButton = document.querySelector('#createButton');
const titleInput = document.querySelector('#titleInput');
const priceInput = document.querySelector('#priceInput');
const locationInput = document.querySelector('#locationInput');
const descriptionInput = document.querySelector('#descriptionInput');
const typeInput = document.querySelector('#typeInput');
const imageInput = document.querySelector('#imageInput');
const imagePreview = document.querySelector('#imagePreview');
let currentImageURL = null;
const maxSize = 2 * 1024 * 1024;
const imageError = document.querySelector('#imageError');
const allowedTypes = [
    "image/jpeg",
    "image/png",
    "image/webp"
];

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

toastClose.addEventListener('click', function(){
    clearTimeout(toastTimer);
    toast.hidden = true;
});

imageInput.addEventListener('change', function(){
    // Get the selected file

    const image = imageInput.files[0];

    if(!allowedTypes.includes(image.type)){
        imageError.textContent = "Only JPG, PNG and WebP images are allowed.";
        imageError.hidden = false;

        imageInput.value = "";
        imagePreview.hidden = true;
        return;
    }
    
    // Release the previous temporary URL, if any
    if(currentImageURL){
        URL.revokeObjectURL(currentImageURL);
        currentImageURL = null;
    }

    // check if no file was selected
    if(!image || !image.type.startsWith('image/')){
        imagePreview.hidden = true;
        imagePreview.removeAttribute('src');
        return;
    }

    if(image){
        console.log("Image size: ", image.size)
    }


    if(image.size > maxSize)
    {
        imageError.textContent = "Image must not exceed 2 MB";
        imageError.hidden = false;

        imageInput.value = "";
        imagePreview.hidden = true;
        return;
    }
    imageError.textContent = "";
    imageError.hidden = true;

    // Create a temporary URL for the image
    currentImageURL = URL.createObjectURL(image);

    // Display the image
    imagePreview.src = currentImageURL;
    imagePreview.hidden = false;
});

createForm.addEventListener('submit', function (event){
    event.preventDefault();
    
    const title = titleInput.value;
    const price = Number(priceInput.value);
    const location = locationInput.value;
    const description = descriptionInput.value;
    const type = typeInput.value;
    const image = imageInput.files[0];
    const property = {
        title: title,
        price: price,
        location: location,
        type: type,
        description: description
    };
    if(!image){
        showToast(
            'Image required!',
            'Please select a property image.',
            'error'
        );
        return;
    }
    if(!allowedTypes.includes(image.type)){
        showToast(
            "Unsupported Image",
            "Only JPG, PNG and WebP are allowed",
            'error'
        );
        return;
    }
    if(image.size > maxSize)
    {
        showToast(
            'Too large',
            "Maximum image size is 2MB",
            'error'
        );
        return;
    }

    // Get form Data
    const formData = new FormData(createForm);

    for(const[key, value] of formData.entries()){
        console.log(key, value);
    }
    // Send property form data to PHP

    console.log("Sending request to:", createForm.action);

    fetch(createForm.action, {
        method: 'POST',
        body: formData
    }).then(function(response){
        if(!response.ok){
            throw new Error("Server returned status " + response.status);
        }

        return response.json();
    }).then(function(data){
        console.log('PHP Response: ', data);

        if(data.success){
            showToast("Success!", data.message, "success");
             setTimeout(function(){
                window.location.replace('create.html');
            }, 3000);
            
        }else{
            showToast("Submission failed", data.message, "error");
        }

       
    

    }).catch(function(error){
        console.error("Fetch error:", error);
        showToast('Connection Error', 'Unable to communicate with the server.', 'error');
    });


    // console.log(property);
    // showToast(
    //     "Validation Successful",
    //     "Property details are ready for submission.",
    //     'success'
    // );
    // const formattedPrice = new Intl.NumberFormat("en-Ng", {
    //     style: 'currency',
    //     currency: 'NGN',
    //     maximumFractionDigits: 0
    // }).format(price);

    // console.log(property.title);
    // console.log(formattedPrice);

});